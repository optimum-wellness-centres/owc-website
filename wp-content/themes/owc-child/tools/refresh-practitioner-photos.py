#!/usr/bin/env python3
"""Local-only Gemini reference edits. Reads the configured key at runtime; never writes it.
Generated masters and usage are kept separately from originals. Installation is a separate step.
"""
import argparse,base64,concurrent.futures,io,json,mimetypes,os,time,urllib.request,urllib.error
from pathlib import Path
from PIL import Image

ROOT=Path(__file__).resolve().parents[4]
REVIEW=ROOT/'local-review'
MODEL='gemini-3-pro-image'
PROMPT='''Edit IMAGE 1 into a natural professional clinic staff portrait of THE EXACT SAME PERSON. IMAGE 1 is the identity and clothing reference; preserve their recognizable facial structure, age, ethnicity, hairline, hairstyle, glasses, facial hair and body type. IMAGE 2 is ONLY a reference for portrait quality, framing, lighting and pose, NEVER identity. Do not blend the two people or copy the reference face or clothing.
Match the strengths of IMAGE 2: a clear realistic full-colour photograph, warm approachable natural smile, relaxed professional posture with shoulders turned slightly and face toward camera, a slightly tighter crop than IMAGE 2: head, shoulders and upper torso only, ending around mid-chest to upper abdomen, with NO waist or hands visible. Keep crown and both shoulders fully inside the frame, about 8-10 percent headroom, head around 35-38 percent of the 3:4 frame height. Relaxed upper body, not stiff; arms may rest naturally outside the lower crop. Do not zoom out to waist or forearms. Preserve the subject's existing clothing type, colours and accessories; restore plausible restrained natural colours if the original is black and white. Remove distracting background, replace with a clean neutral light-grey studio backdrop, approximately #dedede, with subtle natural photographic shading. Keep it visibly grey, not pure white, not coloured. Soft even flattering daylight/studio lighting, neutral white balance, accurate skin colour, sharp eyes, real skin texture and hair detail. Improve low resolution and blur without inventing a different face. Correct awkward crop and harsh shadows. Keep a real-person friendly expression, not a sales grin or fashion model pose. Do not change apparent age, slim the person, beautify, alter ethnicity, add makeup, overwhiten teeth, or produce waxy skin. No added logos, text, watermark, border or props. Output one realistic portrait, 3:4.'''

def key():
    if os.environ.get('OWC_GEMINI_API_KEY'):
        return os.environ['OWC_GEMINI_API_KEY']
    raise RuntimeError('Set OWC_GEMINI_API_KEY')

def part(path):
    image=Image.open(path).convert('RGB')
    image.thumbnail((1600,1600))
    buf=io.BytesIO();image.save(buf,format='JPEG',quality=95)
    return {'inline_data':{'mime_type':'image/jpeg','data':base64.b64encode(buf.getvalue()).decode()}}

def run(row,reference,api_key):
    if row.get('skip_generation') or Path(row['original']).name.lower() in {'male.jpg','female.jpg'}:
        return {'index':row['index'],'name':row['name'],'status':'needs_reference'}
    stem=f"{row['index']:03}-{row['id']}"
    output=Path(row.get('output_directory', REVIEW/'generated'));output.mkdir(parents=True,exist_ok=True)
    dest=output/f'{stem}.png'
    if dest.exists():return {'index':row['index'],'name':row['name'],'status':'existing'}
    prompt = PROMPT
    parts=[part(row['original']),part(reference)]
    if row.get('revision_instruction'):
        parts=[part(row['original'])]
        if row.get('extra_identity_reference'):
            parts.append(part(row['extra_identity_reference']))
        for extra in row.get('extra_identity_references',[]):
            parts.append(part(extra))
        if row.get('revision_mode') == 'refine':
            parts.append(part(Path(row.get('revision_source', REVIEW/'generated'/f'{stem}.png'))))
        prompt='''Produce a realistic colour clinic staff portrait of the EXACT SAME PERSON as IMAGE 1 (the original identity reference). There is no other person's photograph in these references. ''' + ('''IMAGE 2 is the previous candidate: retain its good pose and lighting while making the requested corrections, but IMAGE 1 alone controls identity and apparent age. ''' if row.get('revision_mode') == 'refine' else ('''Additional images are other real identity references of the same person. ''' if row.get('extra_identity_references') or row.get('extra_identity_reference') else '''This is a fresh remake from IMAGE 1 alone. ''')) + '''Use a neutral light grey #dedede photographic backdrop, soft even natural lighting, true skin tones, sharp eyes, real skin and hair texture. Preserve original face structure, age, ethnicity, hair, build and original eyewear unless the specific change below explicitly says otherwise. No invented glasses, age lines, accessories, face slimming or generic model features. Professional relaxed posture, shoulders slightly angled, face toward camera. Head, full crown/hair and both shoulders completely inside frame, about 8-10 percent headroom, crop ending around mid-chest to upper abdomen with no hands or waist visible. Keep natural anatomy and normal head/neck proportions. Output a single 3:4 portrait. The following requested changes take precedence over preserving clothing/accessories: ''' + row['revision_instruction']
    parts.append({'text':prompt})
    payload={'contents':[{'parts':parts}], 'generationConfig':{'responseModalities':['IMAGE'],'imageConfig':{'aspectRatio':'3:4','imageSize':'1K'}}}
    request=urllib.request.Request(f'https://generativelanguage.googleapis.com/v1beta/models/{MODEL}:generateContent',data=json.dumps(payload).encode(),headers={'x-goog-api-key':api_key,'Content-Type':'application/json'})
    start=time.time()
    try:
        with urllib.request.urlopen(request,timeout=240) as response:body=json.load(response)
        image_part=next((p.get('inlineData',p.get('inline_data')) for c in body.get('candidates',[]) for p in c.get('content',{}).get('parts',[]) if p.get('inlineData') or p.get('inline_data')),None)
        if not image_part:raise RuntimeError('No image returned: '+str(body.get('promptFeedback',{})))
        raw=base64.b64decode(image_part['data']);im=Image.open(io.BytesIO(raw));im.verify();dest.write_bytes(raw)
        usage={'model':MODEL,'seconds':round(time.time()-start,1),'usage':body.get('usageMetadata',{}),'responseId':body.get('responseId'),'input':row['original'],'reference':str(reference),'prompt':prompt}
        (output/f'{stem}.json').write_text(json.dumps(usage,indent=2))
        return {'index':row['index'],'name':row['name'],'status':'generated','seconds':usage['seconds']}
    except urllib.error.HTTPError as error:
        try:msg=json.loads(error.read()).get('error',{}).get('message','')
        except Exception:msg=''
        return {'index':row['index'],'name':row['name'],'status':'error','code':error.code,'message':msg[:350]}
    except Exception as error:return {'index':row['index'],'name':row['name'],'status':'error','message':str(error)[:250]}

def main():
    parser=argparse.ArgumentParser();parser.add_argument('--reference', type=Path, required=True);parser.add_argument('--indices',required=True);parser.add_argument('--workers',type=int,default=2);parser.add_argument('--revision',type=int);args=parser.parse_args()
    ids={int(n) for n in args.indices.split(',')};rows=json.loads((REVIEW/'practitioners.json').read_text());reference=args.reference
    selected=[r.copy() for r in rows if r['index'] in ids]
    if args.revision:
        revisions=json.loads((REVIEW/f'revision-{args.revision}-instructions.json').read_text())
        for row in selected:
            instruction=revisions[str(row['index'])]
            if instruction.get('extra_identity_references'):
                row['extra_identity_references']=instruction['extra_identity_references']
            if instruction.get('extra_identity_reference'):
                row['extra_identity_reference']=instruction['extra_identity_reference']
            if instruction.get('source_revision'):
                row['revision_source']=str(REVIEW/f"revisions/v{instruction['source_revision']}"/f"{row['index']:03}-{row['id']}.png")
            row.update(output_directory=str(REVIEW/f'revisions/v{args.revision}'),revision_instruction=instruction['instruction'],revision_mode=instruction['mode'])
    (REVIEW/'generated').mkdir(exist_ok=True);api_key=key()
    with concurrent.futures.ThreadPoolExecutor(max_workers=args.workers) as executor:
        futures=[executor.submit(run,r,reference,api_key) for r in selected]
        for future in concurrent.futures.as_completed(futures):
            result=future.result();print(json.dumps(result),flush=True)
            with (REVIEW/'generation-log.jsonl').open('a') as log:log.write(json.dumps(result)+'\n')
            if result.get('code') in [401,402,403]:
                for f in futures:f.cancel()
                break

if __name__=='__main__':main()

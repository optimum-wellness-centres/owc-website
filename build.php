<?php
// Run from the command line. The demo substitutes a small fixture for WordPress.
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/directory.php';

$clinics = [
 ['Crowfoot','Calgary NW','Physiotherapy|/physiotherapy','Massage therapy'],
 ['Renfrew','Calgary NE','Chiropractic','Acupuncture'],
 ['Victoria Park','Calgary SE','Physiotherapy','Chiropractic'],
 ['Airdrie','Airdrie','Chiropractic','Massage therapy'],
 ['Shawnessy','Calgary SW','Acupuncture','Chiropractic'],
 ['Bowness','Calgary NW','Massage therapy','Physiotherapy'],
];
function get_post_meta($id, $key, $single) {
    if ($id < 0 || !preg_match('/^owc_hours_(mon|tue|wed|thu|fri|sat|sun)_(open|close)$/', $key, $m)) return '';
    if ($m[1] === 'sun' || ($m[1] === 'sat' && $id % 2)) return '';
    $range = $m[1] === 'sat' ? ['09:00','13:00'] : ($id % 2 ? ['09:00','17:00'] : ['08:00','18:00']);
    return $range[(int)($m[2]==='close')];
}
if (owc_example_get_hours(-1)!==[] || count(owc_example_parse_services("One\n \r\nTwo|/two"))!==2 || owc_example_format_time('13:30')!=='1:30 PM') exit(1);
$data = [];
foreach ($clinics as $id=>[$name,$region,$a,$b]) {
   $data[] = ['name'=>$name,'region'=>$region,'image'=>strtolower(str_replace(' ','-',$name)),
    'services'=>array_column(owc_example_parse_services($a."\n".$b),'name'),'hours'=>owc_example_get_hours($id)];
}
file_put_contents(__DIR__.'/clinics.js', "const clinics = ".json_encode($data,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).";\n");

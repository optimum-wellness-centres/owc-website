/**
 * Front page service layout. Move the existing Divi modules rather than
 * recreating their titles, URLs or image alt text. If the editor changes the
 * section structure, leave the original layout intact.
 */
(function () {
	'use strict';

	var serviceNames = [
		'CHIROPRACTIC',
		'PHYSIOTHERAPY',
		'MASSAGE THERAPY',
		'ACUPUNCTURE',
		'PSYCHOLOGICAL SUPPORT',
		'NATUROPATHIC MEDICINE',
		'CUSTOM ORTHOTICS',
		'MORE SERVICES'
	];

	function clean(value) {
		return (value || '').replace(/\s+/g, ' ').trim().toUpperCase();
	}

	function headingWithText(root, text) {
		return Array.prototype.find.call(
			root.querySelectorAll('h2, h3, h4, h5, h6'),
			function (heading) { return clean(heading.textContent) === text; }
		);
	}

	function markGroups(section, names, className) {
		if (!section) return;
		var groups = names.map(function (name) {
			var label = Array.prototype.find.call(
				section.querySelectorAll('h3, h4, h5, h6, p, strong'),
				function (node) { return clean(node.textContent) === name; }
			);
			return label && label.closest('.et_pb_column');
		});
		if (groups.some(function (group) { return !group; }) || new Set(groups).size !== names.length) return;
		groups.forEach(function (group) { group.classList.add(className); });
		return groups;
	}

	function alignAccent(heading, section) {
		var accent = Array.prototype.find.call(
			section.querySelectorAll('.et_pb_divider'),
			function (divider) {
				return !!(heading.compareDocumentPosition(divider) & Node.DOCUMENT_POSITION_FOLLOWING);
			}
		);
		if (!accent) return;
		accent.classList.add('owc-home-heading-accent');
		function place() {
			var left = heading.getBoundingClientRect().left - accent.parentElement.getBoundingClientRect().left;
			accent.style.setProperty('margin-left', Math.round(left) + 'px', 'important');
			accent.style.setProperty('margin-right', 'auto', 'important');
		}
		requestAnimationFrame(place);
		window.addEventListener('resize', place, { passive: true });
	}

	function layoutConditions(section, groups) {
		if (!section || !groups) return;
		var heading = section.querySelector('.owc-conditions-title');
		if (!heading || section.querySelector('.owc-conditions-shell')) return;
		var records = groups.map(function (group) {
			var body = group.querySelector('.et_pb_text_inner');
			var paragraphs = body && Array.from(body.children).filter(function (node) {
				return node.tagName === 'P' && clean(node.textContent);
			});
			return paragraphs && paragraphs.length > 1 ? {
				label: paragraphs[0].textContent.trim(),
				image: group.querySelector('.et_pb_image img'),
				items: paragraphs.slice(1)
			} : null;
		});
		if (records.some(function (record) { return !record || !record.image; })) return;

		var healthyChoices = records.find(function (record) {
			return clean(record.label) === 'HEALTHY LIFE CHOICES';
		});
		if (healthyChoices) {
			['Improved Balance', 'Healthy Eating Habits'].forEach(function (text) {
				if (healthyChoices.items.some(function (item) { return clean(item.textContent) === clean(text); })) return;
				var paragraph = document.createElement('p');
				paragraph.textContent = text;
				healthyChoices.items.push(paragraph);
			});
		}

		// The existing eight-item list already contains two clear sets. Split
		// only this known set; future editorial changes keep their own grouping.
		var painNames = ['BACK AND PELVIC PAIN', 'NECK PAIN AND HEADACHES', 'ARM AND HAND PAIN', 'LEG AND FOOT PAIN'];
		if (records[0].items.length === 8 && records[0].items.slice(4).every(function (item, index) {
			return clean(item.textContent) === painNames[index];
		})) {
			var chiropractic = headingWithText(document, 'CHIROPRACTIC');
			var painPhoto = chiropractic && chiropractic.closest('.et_pb_column').querySelector('img');
			records.splice(1, 0, {
				label: 'PAIN & MOBILITY',
				image: (painPhoto || records[0].image).cloneNode(true),
				items: records[0].items.splice(4)
			});
		}

		var oldRows = Array.from(new Set(groups.map(function (group) {
			return group.closest('.et_pb_row');
		}).concat([heading.closest('.et_pb_row')])));
		var shell = document.createElement('div');
		shell.className = 'owc-conditions-shell';
		// Keep existing links to this section working after retiring its row.
		var anchorRow = oldRows.find(function (row) { return row && row.id === 'conditions'; });
		if (anchorRow) {
			shell.id = anchorRow.id;
			anchorRow.removeAttribute('id');
		}
		var header = document.createElement('header');
		header.className = 'owc-conditions-header';
		var accent = section.querySelector('.et_pb_divider');
		var grid = document.createElement('div');
		grid.className = 'owc-home-condition-grid';
		section.insertBefore(shell, section.firstChild);
		shell.appendChild(header);
		header.appendChild(heading);
		if (accent) {
			accent.classList.add('owc-conditions-accent');
			header.appendChild(accent);
		}
		shell.appendChild(grid);
		records.forEach(function (record, index) {
			var article = document.createElement('article');
			article.className = 'owc-condition';
			var top = document.createElement('div');
			top.className = 'owc-condition-header';
			var label = document.createElement('h3');
			label.id = 'owc-condition-title-' + index;
			label.textContent = record.label;
			article.setAttribute('aria-labelledby', label.id);
			record.image.classList.add('owc-condition-photo');
			record.image.alt = '';
			record.image.removeAttribute('title');
			top.appendChild(record.image);
			top.appendChild(label);
			article.appendChild(top);
			var list = document.createElement('ul');
			list.className = 'owc-condition-items';
			record.items.forEach(function (paragraph) {
				var item = document.createElement('li');
				while (paragraph.firstChild) item.appendChild(paragraph.firstChild);
				list.appendChild(item);
			});
			article.appendChild(list);
			grid.appendChild(article);
		});
		groups.forEach(function (group) { group.remove(); });
		oldRows.forEach(function (row) {
			if (row && !row.textContent.trim() && !row.querySelector('img, video, iframe, input')) row.remove();
		});
	}

	function layoutDirectory(section, groups) {
		if (!section || !groups || section.querySelector('.owc-directory-shell')) return;
		var heading = headingWithText(section, 'CHIROPRACTOR, PHYSIOTHERAPY, AND WELLNESS SERVICES NEAR CALGARY');
		if (!heading) return;
		var records = groups.map(function (group) {
			var body = group.querySelector('.et_pb_text_inner');
			var paragraphs = body && Array.from(body.children).filter(function (node) {
				return node.tagName === 'P' && clean(node.textContent);
			});
			return paragraphs && paragraphs.length > 1 ? {
				label: paragraphs[0].textContent.trim(),
				items: paragraphs.slice(1)
			} : null;
		});
		if (records.some(function (record) { return !record; })) return;
		var oldRows = Array.from(new Set(groups.map(function (group) {
			return group.closest('.et_pb_row');
		}).concat([heading.closest('.et_pb_row')])));
		var shell = document.createElement('div');
		shell.className = 'owc-directory-shell';
		var intro = document.createElement('header');
		intro.className = 'owc-directory-intro';
		heading.classList.add('owc-directory-title');
		intro.appendChild(heading);
		var accent = section.querySelector('.et_pb_divider');
		if (accent) {
			accent.classList.add('owc-directory-accent');
			intro.appendChild(accent);
		}
		var physio = headingWithText(document, 'PHYSIOTHERAPY');
		var photoColumn = physio && physio.closest('.et_pb_column');
		var photo = photoColumn && photoColumn.querySelector('.et_pb_image img');
		if (photo) {
			var figure = document.createElement('div');
			figure.className = 'owc-directory-photo';
			var image = photo.cloneNode(true);
			image.alt = '';
			image.removeAttribute('title');
			figure.appendChild(image);
			intro.appendChild(figure);
		}
		shell.appendChild(intro);
		var lists = document.createElement('div');
		lists.className = 'owc-directory-groups';
		records.forEach(function (record, index) {
			var group = document.createElement('section');
			group.className = 'owc-directory-group';
			var label = document.createElement('h3');
			label.id = 'owc-directory-label-' + index;
			label.textContent = record.label;
			group.setAttribute('aria-labelledby', label.id);
			group.appendChild(label);
			var list = document.createElement('ul');
			list.className = 'owc-directory-links';
			record.items.forEach(function (paragraph) {
				var item = document.createElement('li');
				while (paragraph.firstChild) item.appendChild(paragraph.firstChild);
				list.appendChild(item);
			});
			group.appendChild(list);
			lists.appendChild(group);
		});
		shell.appendChild(lists);
		section.insertBefore(shell, section.firstChild);
		groups.forEach(function (group) { group.remove(); });
		oldRows.forEach(function (row) {
			if (row && !row.textContent.trim() && !row.querySelector('img, video, iframe, input')) row.remove();
		});
		section.classList.add('owc-directory-ready');
	}

	function init() {
		[
			['CONDITIONS & INJURIES WE HELP WITH', 'owc-home-conditions-modern'],
			['CHIROPRACTOR, PHYSIOTHERAPY, AND WELLNESS SERVICES NEAR CALGARY', 'owc-home-directory-modern'],
			['WELLNESS BLOGS', 'owc-home-journal-modern']
		].forEach(function (item) {
			var sectionHeading = headingWithText(document, item[0]);
			var relatedSection = sectionHeading && sectionHeading.closest('.et_pb_section');
			if (relatedSection && !headingWithText(relatedSection, 'OPTIMUM WELLNESS CENTRES REHABILITATION SERVICES')) {
				relatedSection.classList.add(item[1]);
				if (item[1] === 'owc-home-conditions-modern') {
					sectionHeading.classList.add('owc-conditions-title');
				}
			}
		});
		var conditionSection = document.querySelector('.owc-home-conditions-modern');
		var conditionGroups = markGroups(conditionSection, [
			'INJURY & PAIN SOLUTION',
			'CHRONIC CONDITION SOLUTIONS',
			'INTERNAL HEALTH CONDITIONS',
			'MENTAL HEALTH CONDITIONS',
			'HEALTHY LIFE CHOICES'
		], 'owc-home-condition-group');
		layoutConditions(conditionSection, conditionGroups);
		var directorySection = document.querySelector('.owc-home-directory-modern');
		var directoryGroups = markGroups(directorySection, [
			'REHABILITATION SERVICES',
			'SPECIALITY SERVICES'
		], 'owc-home-directory-group');
		layoutDirectory(directorySection, directoryGroups);

		var heading = headingWithText(document, 'OPTIMUM WELLNESS CENTRES REHABILITATION SERVICES');
		if (!heading) return;

		var section = heading.closest('.et_pb_section');
		var headingRow = heading.closest('.et_pb_row');
		if (!section || !headingRow) return;
		alignAccent(heading, section);

		var titles = serviceNames.map(function (name) {
			var title = headingWithText(section, name);
			return title;
		});
		var tiles = titles.map(function (title) {
			return title && title.closest('.et_pb_column');
		});

		// A partial move would strand content or links, so require the exact
		// eight distinct columns that make up the published service grid.
		if (tiles.some(function (tile) { return !tile; }) || new Set(tiles).size !== 8) return;
		if (tiles.some(function (tile) { return tile.contains(heading); })) return;

		var oldRows = Array.from(new Set(tiles.map(function (tile) {
			return tile.closest('.et_pb_row');
		})));
		var layout = document.createElement('div');
		layout.className = 'owc-services-layout';
		var featured = document.createElement('div');
		featured.className = 'owc-services-featured';
		layout.appendChild(featured);
		headingRow.after(layout);

		tiles.forEach(function (tile, index) {
			var title = titles[index];
			var link = tile.querySelector('a[href]');
			if (link && !title.querySelector('a[href]')) {
				var titleLink = document.createElement('a');
				titleLink.href = link.href;
				titleLink.textContent = title.textContent;
				title.textContent = '';
				title.appendChild(titleLink);
			}
			if ((index === 6 || index === 7) && typeof owcHomeServiceImages !== 'undefined') {
				var image = tile.querySelector('.et_pb_image img');
				var replacement = index === 6 ? owcHomeServiceImages.orthotics : owcHomeServiceImages.more;
				if (image && replacement) {
					image.src = replacement;
					image.removeAttribute('srcset');
					image.removeAttribute('sizes');
					image.removeAttribute('data-src');
					image.removeAttribute('data-srcset');
					image.alt = index === 6 ? 'Placing a custom orthotic insole into a shoe' : 'Laser therapy applied to a knee';
				}
			}
			tile.classList.add('owc-service-tile', 'owc-service-featured');
			featured.appendChild(tile);
		});

		oldRows.forEach(function (row) {
			if (row && !row.querySelector('.et_pb_column, .et_pb_module')) row.remove();
		});
		section.classList.add('owc-home-services-modern');
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
}());

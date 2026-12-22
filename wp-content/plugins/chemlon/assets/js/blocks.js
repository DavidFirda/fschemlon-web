/*
 * FS Chemlon blocks in the block editor. No build step: plain JavaScript with the wp.* globals.
 * Each block shows its real look (rendered on the server) and has its settings in the sidebar:
 * variant, the edge above the section, texts, photos and – for the people block – the people cards.
 */
(function (wp, config) {
  'use strict';
  if (!wp || !config) return;

  var el = wp.element.createElement;
  var Fragment = wp.element.Fragment;
  var useState = wp.element.useState;
  var be = wp.blockEditor;
  var c = wp.components;
  var useSelect = wp.data.useSelect;
  var ServerSideRender = wp.serverSideRender;

  var EDGE_PATHS = {
    vlna: 'M1 13V9C6 4 12 3 17 4s10 4 14 6v3z',
    obluk: 'M1 13v-1Q16-4 31 12v1z',
    sikmo: 'M1 13V4l30 9z',
    cipka: 'M1 13a3.75 3 0 0 1 7.5 0a3.75 3 0 0 1 7.5 0a3.75 3 0 0 1 7.5 0a3.75 3 0 0 1 7.5 0z',
    rovno: 'M1 13V7h30v6z'
  };

  function edgeIcon(key) {
    return el('svg', { viewBox: '0 0 32 14', width: 32, height: 14, 'aria-hidden': 'true' }, el('path', { d: EDGE_PATHS[key] || EDGE_PATHS.rovno, fill: 'currentColor' }));
  }

  /* Preview of one photo from the media library with its file name and size; warns when it is too small. */
  function Thumb(props) {
    var media = useSelect(function (select) { return props.id ? select('core').getMedia(props.id) : null; }, [props.id]);
    var d = media && media.media_details ? media.media_details : null;
    var src = d && d.sizes && d.sizes.medium ? d.sizes.medium.source_url : (d && d.sizes && d.sizes.thumbnail ? d.sizes.thumbnail.source_url : (media ? media.source_url : ''));
    var file = media ? (media.source_url || '').split('/').pop() : '';
    var weak = props.min && d && d.width && d.width < props.min;
    return el('span', { className: 'chemlon-thumb-wrap' + (weak ? ' is-weak' : '') },
      el('span', { className: 'chemlon-thumb' }, src ? el('img', { src: src, alt: '' }) : el(c.Spinner)),
      media ? el('span', { className: 'chemlon-thumb-info' },
        el('span', { className: 'chemlon-thumb-name', title: file }, file),
        d && d.width ? el('span', null, d.width + ' × ' + d.height + ' px') : null,
        weak ? el('span', { className: 'chemlon-thumb-warn' }, 'Malá fotka – sem odporúčame aspoň ' + props.min + ' px') : null
      ) : null
    );
  }

  function ImageField(props) {
    var id = props.value || 0;
    return el(be.MediaUploadCheck, null,
      el('div', { className: 'chemlon-field-image' },
        el('p', { className: 'chemlon-field-label' }, props.label),
        id ? el(Thumb, { id: id, min: props.min }) : null,
        el(be.MediaUpload, {
          onSelect: function (m) { props.onChange(m.id); },
          allowedTypes: ['image'],
          value: id,
          render: function (o) { return el(c.Button, { variant: 'secondary', onClick: o.open }, id ? 'Zmeniť fotku' : 'Vybrať fotku'); }
        }),
        id ? el(c.Button, { variant: 'link', isDestructive: true, className: 'chemlon-remove', onClick: function () { props.onChange(0); } }, 'Odstrániť') : null,
        props.help ? el('p', { className: 'components-base-control__help' }, props.help) : null
      )
    );
  }

  function ImagesField(props) {
    var ids = (props.value || []).slice();
    function move(i, d) {
      var j = i + d;
      if (j < 0 || j >= ids.length) return;
      var t = ids[i]; ids[i] = ids[j]; ids[j] = t;
      props.onChange(ids);
    }
    return el(be.MediaUploadCheck, null,
      el('div', { className: 'chemlon-field-images' },
        el('p', { className: 'chemlon-field-label' }, props.label),
        el('ul', { className: 'chemlon-thumbs' }, ids.map(function (id, i) {
          return el('li', { key: id + '-' + i },
            el(Thumb, { id: id, min: props.min }),
            el('span', { className: 'chemlon-thumb-actions' },
              el(c.Button, { size: 'small', label: 'Posunúť skôr', icon: 'arrow-left-alt2', disabled: i === 0, onClick: function () { move(i, -1); } }),
              el(c.Button, { size: 'small', label: 'Posunúť neskôr', icon: 'arrow-right-alt2', disabled: i === ids.length - 1, onClick: function () { move(i, 1); } }),
              el(c.Button, { size: 'small', label: 'Odstrániť', icon: 'no-alt', isDestructive: true, onClick: function () { props.onChange(ids.filter(function (_, k) { return k !== i; })); } })
            )
          );
        })),
        el(be.MediaUpload, {
          onSelect: function (list) { props.onChange(list.map(function (m) { return m.id; })); },
          allowedTypes: ['image'],
          multiple: true,
          gallery: true,
          value: ids,
          render: function (o) { return el(c.Button, { variant: 'secondary', onClick: o.open }, ids.length ? 'Upraviť výber fotiek' : 'Vybrať fotky'); }
        }),
        props.help ? el('p', { className: 'components-base-control__help' }, props.help) : null
      )
    );
  }

  function field(f, attributes, setAttributes) {
    var value = attributes[f.key];
    var set = function (v) { var o = {}; o[f.key] = v; setAttributes(o); };
    var common = { key: f.key, label: f.label, help: f.help || undefined, __nextHasNoMarginBottom: true };
    switch (f.type) {
      case 'toggle': return el(c.ToggleControl, Object.assign(common, { checked: !!value, onChange: set }));
      case 'select': return el(c.SelectControl, Object.assign(common, { value: value, __next40pxDefaultSize: true, onChange: set,
        options: Object.keys(f.options || {}).map(function (k) { return { label: f.options[k], value: k }; }) }));
      case 'textarea': return el(c.TextareaControl, Object.assign(common, { value: value || '', rows: 4, onChange: set }));
      case 'lines': return el(c.TextareaControl, Object.assign(common, { value: value || '', rows: 6, onChange: set, className: 'chemlon-lines' }));
      case 'number': return el(c.TextControl, Object.assign(common, { type: 'number', value: value || 0, onChange: function (v) { set(parseInt(v, 10) || 0); } }));
      case 'url': return el(c.TextControl, Object.assign(common, { type: 'text', value: value || '', placeholder: '/stranka alebo https://…', onChange: set }));
      case 'image': return el(ImageField, { key: f.key, label: f.label, help: f.help, min: f.min, value: value, onChange: set });
      case 'images': return el(ImagesField, { key: f.key, label: f.label, help: f.help, min: f.min, value: value, onChange: set });
      default: return el(c.TextControl, Object.assign(common, { value: value || '', onChange: set }));
    }
  }

  /* People cards editor. A page keeps who is on it, the order and the position under the name; everything else
     belongs to the person (menu Osoby) and is the same on the whole site. Changes of a person made here are
     ordinary unsaved changes of that record: WordPress offers to save them together with the page. */
  var PERSON = 'chemlon_osoba';
  var EN = config.lang === 'en';
  var PERSON_FIELDS = [['bio', 'Krátky životopis (ukáže sa po rozbalení; prázdny riadok = nový odsek)', 'textarea', true],
    ['since', 'Od kedy (napr. Od roku 1999)', 'text', true], ['points', 'Body (každý na nový riadok)', 'textarea', true], ['phone', 'Telefón', 'text', false],
    ['pos', 'Výrez fotky', 'select', false, [{ label: 'Tvár hore', value: 'hore' }, { label: 'Stred fotky', value: 'stred' }]]];

  function metaKey(key, translated) { return 'chemlon_' + key + (EN && translated ? '_en' : ''); }
  function titleOf(rec) { return rec && rec.title ? (typeof rec.title === 'string' ? rec.title : rec.title.raw || rec.title.rendered || '') : ''; }
  function personRecord(select, id) {
    var rec = id ? select('core').getEditedEntityRecord('postType', PERSON, id) : null;
    return rec && rec.id ? rec : null;
  }
  function plainKey(name) {
    return name.split(/[\s,]+/).filter(function (w) { return w && w.indexOf('.') < 0; }).join(' ').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
  }

  function PersonRow(props) {
    var row = props.row;
    var rec = useSelect(function (select) { return personRecord(select, row.id); }, [row.id]);
    var loading = useSelect(function (select) { return row.id && !select('core').hasFinishedResolution('getEditedEntityRecord', ['postType', PERSON, row.id]) && !select('core').hasFinishedResolution('getEntityRecord', ['postType', PERSON, row.id]); }, [row.id]);
    var name = rec ? titleOf(rec) : (row.name || (loading ? 'Načítavam…' : 'Osoba bola odstránená'));
    var meta = (rec && rec.meta) || {};
    function edit(changes) { wp.data.dispatch('core').editEntityRecord('postType', PERSON, row.id, changes); }
    function setMeta(key, v) { var m = {}; m[key] = v; edit({ meta: Object.assign({}, meta, m) }); }
    var mainRole = meta[metaKey('role', true)] || meta.chemlon_role || '';
    return el(c.PanelBody, { title: name + (row.role || mainRole ? ' – ' + (row.role || mainRole) : ''), initialOpen: props.initialOpen },
      el(c.TextControl, { label: 'Pozícia pod menom – len na tejto stránke', value: row.role || '', placeholder: mainRole, onChange: props.onRole, help: mainRole ? 'Prázdne = hlavná pozícia osoby.' : undefined, __nextHasNoMarginBottom: true, __next40pxDefaultSize: true }),
      rec ? el('div', { className: 'chemlon-person-shared' },
        el('p', { className: 'chemlon-field-label' }, EN ? 'Rovnaké na celom webe (anglický text)' : 'Rovnaké na celom webe'),
        el('p', { className: 'components-base-control__help' }, 'Zmena sa prejaví pri tejto osobe na každej stránke.'),
        el(c.TextControl, { label: 'Meno', value: titleOf(rec), onChange: function (v) { edit({ title: v }); }, __nextHasNoMarginBottom: true, __next40pxDefaultSize: true }),
        PERSON_FIELDS.map(function (f) {
          var key = metaKey(f[0], f[3]);
          var common = { key: key, label: f[1], value: meta[key] || '', onChange: function (v) { setMeta(key, v); }, __nextHasNoMarginBottom: true };
          if (f[2] === 'select') return el(c.SelectControl, Object.assign(common, { value: meta[key] || 'hore', options: f[4], __next40pxDefaultSize: true }));
          if (EN && f[3] && meta['chemlon_' + f[0]]) common.placeholder = meta['chemlon_' + f[0]];
          return f[2] === 'textarea' ? el(c.TextareaControl, Object.assign(common, { rows: 5 })) : el(c.TextControl, Object.assign(common, { __next40pxDefaultSize: true }));
        }),
        el(ImageField, { label: 'Fotka', min: 600, value: rec.featured_media || 0, onChange: function (v) { edit({ featured_media: v }); } })
      ) : null,
      el('div', { className: 'chemlon-people-actions' },
        el(c.Button, { variant: 'tertiary', icon: 'arrow-up-alt2', disabled: props.first, onClick: function () { props.onMove(-1); } }, 'Vyššie'),
        el(c.Button, { variant: 'tertiary', icon: 'arrow-down-alt2', disabled: props.last, onClick: function () { props.onMove(1); } }, 'Nižšie'),
        el(c.Button, { variant: 'tertiary', isDestructive: true, onClick: props.onRemove }, 'Odobrať z tejto stránky')
      )
    );
  }

  function PeopleEditor(props) {
    var people = props.value || [];
    var opened = useState(-1);
    var fresh = useState('');
    var busy = useState(false);
    var all = useSelect(function (select) { return select('core').getEntityRecords('postType', PERSON, { per_page: 100, orderby: 'title', order: 'asc', status: 'publish' }); }, []) || [];
    var here = people.map(function (p) { return p.id; });
    function replace(i, row) { props.onChange(people.map(function (p, k) { return k === i ? row : p; })); }
    function move(i, d) {
      var j = i + d;
      if (j < 0 || j >= people.length) return;
      var next = people.slice(); var t = next[i]; next[i] = next[j]; next[j] = t;
      opened[1](-1);
      props.onChange(next);
    }
    function add(id) {
      if (!id || here.indexOf(id) >= 0) return;
      opened[1](id);
      props.onChange(people.concat([{ id: id, role: '' }]));
    }
    function create() {
      var name = fresh[0].trim();
      if (!name) return;
      var same = all.filter(function (p) { return plainKey(titleOf(p)) === plainKey(name); })[0];
      if (same) { fresh[1](''); add(same.id); return; }
      busy[1](true);
      wp.data.dispatch('core').saveEntityRecord('postType', PERSON, { title: name, status: 'publish' }).then(function (rec) {
        busy[1](false);
        if (rec && rec.id) { fresh[1](''); add(rec.id); }
      }, function () { busy[1](false); });
    }
    return el('div', { className: 'chemlon-people-editor' },
      people.map(function (p, i) {
        return el(PersonRow, {
          key: (p.id || p.name) + '-' + i, row: p, first: i === 0, last: i === people.length - 1, initialOpen: !!p.id && opened[0] === p.id,
          onRole: function (v) { replace(i, Object.assign({}, p, { role: v })); },
          onMove: function (d) { move(i, d); },
          onRemove: function () { props.onChange(people.filter(function (_, k) { return k !== i; })); }
        });
      }),
      el('div', { className: 'chemlon-add-person' },
        el(c.ComboboxControl, { label: 'Pridať osobu zo zoznamu', value: null, options: all.filter(function (p) { return here.indexOf(p.id) < 0; }).map(function (p) { return { value: p.id, label: titleOf(p) }; }), onChange: function (v) { add(parseInt(v, 10)); }, __nextHasNoMarginBottom: true, __next40pxDefaultSize: true }),
        el(c.TextControl, { label: 'Alebo nová osoba – meno', value: fresh[0], onChange: fresh[1], __nextHasNoMarginBottom: true, __next40pxDefaultSize: true }),
        el(c.Button, { variant: 'primary', disabled: !fresh[0].trim() || busy[0], isBusy: busy[0], onClick: create }, 'Vytvoriť a pridať')
      )
    );
  }

  /* The preview shows unsaved changes of the persons too. */
  function PeoplePreview(props) {
    var rows = props.attributes.people || [];
    var people = useSelect(function (select) {
      return JSON.stringify(rows.map(function (p) {
        var rec = personRecord(select, p.id);
        if (!rec) return p;
        var m = rec.meta || {};
        var live = { name: titleOf(rec), photo: rec.featured_media || 0, role: m[metaKey('role', true)] || m.chemlon_role || '', phone: m.chemlon_phone || '', pos: m.chemlon_pos || '' };
        ['bio', 'since', 'points'].forEach(function (k) { live[k] = m[metaKey(k, true)] || m['chemlon_' + k] || ''; });
        return { id: p.id, role: p.role || '', live: live };
      }));
    }, [rows]);
    return el(ServerSideRender, Object.assign({}, props, { attributes: Object.assign({}, props.attributes, { people: JSON.parse(people) }) }));
  }

  Object.keys(config.blocks).forEach(function (id) {
    var def = config.blocks[id];
    var name = 'chemlon/' + id;
    wp.blocks.registerBlockType(name, {
      apiVersion: 3,
      title: def.title,
      description: def.description,
      category: 'chemlon',
      icon: def.icon,
      attributes: def.attributes,
      supports: { html: false, multiple: !def.dynamic },
      edit: function (props) {
        var a = props.attributes;
        var set = props.setAttributes;
        // The preview is drawn in the language of the edited page.
        var editor = wp.data.select('core/editor');
        var postId = editor && editor.getCurrentPostId ? editor.getCurrentPostId() : 0;
        var panels = [];
        if (def.variants || def.edge) {
          panels.push(el(c.PanelBody, { key: 'look', title: 'Vzhľad časti', initialOpen: true },
            def.variants ? el(c.RadioControl, {
              label: 'Variant',
              selected: a.variant,
              options: Object.keys(def.variants).map(function (k) { return { label: def.variants[k], value: k }; }),
              onChange: function (v) { set({ variant: v }); }
            }) : null,
            def.edge ? el('fieldset', { className: 'chemlon-edges' },
              el('legend', null, 'Prechod nad časťou'),
              el('div', { className: 'chemlon-edge-buttons' }, Object.keys(config.edges).map(function (k) {
                return el(c.Button, { key: k, isPressed: a.edge === k, onClick: function () { set({ edge: k }); }, className: 'chemlon-edge-button' }, edgeIcon(k), el('span', null, config.edges[k]));
              })),
              el('p', { className: 'components-base-control__help' }, 'Tvar hrany, ktorou sa táto časť napája na predchádzajúcu.')
            ) : null
          ));
        }
        if (def.fields.length) {
          panels.push(el(c.PanelBody, { key: 'fields', title: 'Texty a fotky', initialOpen: !def.variants }, def.fields.map(function (f) { return field(f, a, set); })));
        }
        if (def.people) {
          panels.push(el(c.PanelBody, { key: 'people', title: 'Ľudia', initialOpen: true }, el(PeopleEditor, { value: a.people, onChange: function (v) { set({ people: v }); } })));
        }
        var preview = el(c.Disabled, null, el(def.people ? PeoplePreview : ServerSideRender, { block: name, attributes: a, httpMethod: 'POST', urlQueryArgs: postId ? { post_id: postId } : {} }));
        return el('div', be.useBlockProps({ className: 'chemlon-block chemlon-block--' + id }),
          el(be.InspectorControls, null, panels),
          def.people && !(a.people || []).length ? el(c.Placeholder, { icon: def.icon, label: def.title, instructions: 'Ľudí pridáte v paneli vpravo (Nastavenia bloku → Ľudia).' }) : preview
        );
      },
      save: function () { return null; }
    });
  });
})(window.wp, window.chemlonBlocks);

jQuery(function ($) {
  var frame;
  $('#ms_gallery_btn').on('click', function (e) {
    e.preventDefault();
    if (!frame) frame = wp.media({ title: 'Project gallery', button: { text: 'Use these images' }, multiple: 'add', library: { type: 'image' } });
    frame.on('open', function () {
      var ids = $('#ms_gallery').val().split(',').filter(Boolean), sel = frame.state().get('selection');
      ids.forEach(function (id) { var a = wp.media.attachment(id); a.fetch(); sel.add(a); });
    });
    frame.off('select').on('select', function () {
      var ids = [], html = '';
      frame.state().get('selection').each(function (a) { ids.push(a.id); var u = (a.attributes.sizes && a.attributes.sizes.thumbnail) ? a.attributes.sizes.thumbnail.url : a.attributes.url; html += '<img src="' + u + '" width="80" height="80" style="border-radius:4px;object-fit:cover">'; });
      $('#ms_gallery').val(ids.join(',')); $('#ms_gallery_preview').html(html);
    });
    frame.open();
  });
});

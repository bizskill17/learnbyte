jQuery(function($){
  $(document).on('click','.lb-media-select',function(e){
    e.preventDefault(); const btn=$(this), box=btn.closest('div'), input=box.find('.lb-media-id'), preview=box.find('.lb-media-preview');
    const frame=wp.media({title:'Select image',button:{text:'Use this image'},multiple:false});
    frame.on('select',function(){const a=frame.state().get('selection').first().toJSON();input.val(a.id);preview.html('<img src="'+a.url+'" alt="">');btn.text('Change Image');}); frame.open();
  });
});

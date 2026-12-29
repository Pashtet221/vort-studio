jQuery(function($){
 $(document).on('click','.buro-media-select',function(){
  const button=$(this), input=button.siblings('.buro-media-url');
  const frame=wp.media({title:'Выберите изображение',button:{text:'Использовать'},library:{type:'image'},multiple:false});
  frame.on('select',function(){const a=frame.state().get('selection').first().toJSON();input.val(a.url);button.siblings('img').attr('src',a.url);});
  frame.open();
 });
});

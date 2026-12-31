jQuery(function ($) {
  $(document).on('click', '.tinti-escolher', function () {
    var bloco = $(this).closest('.tinti-galeria');
    var campo = bloco.find('.tinti-ids');
    var janela = wp.media({ title: 'Galeria de fotos', library: { type: 'image' }, multiple: 'add', button: { text: 'Usar estas fotos' } });
    janela.on('open', function () {
      var selecao = janela.state().get('selection');
      String(campo.val()).split(',').filter(Boolean).forEach(function (id) {
        var anexo = wp.media.attachment(id);
        anexo.fetch();
        selecao.add(anexo);
      });
    });
    janela.on('select', function () {
      var ids = [];
      var caixa = bloco.find('.tinti-miniaturas').empty();
      janela.state().get('selection').each(function (anexo) {
        var dados = anexo.toJSON();
        ids.push(dados.id);
        var url = dados.sizes && dados.sizes.thumbnail ? dados.sizes.thumbnail.url : dados.url;
        $('<img>', { src: url, width: 80, height: 80, alt: '' }).appendTo(caixa);
      });
      campo.val(ids.join(','));
    });
    janela.open();
  });
  $(document).on('click', '.tinti-limpar', function () {
    var bloco = $(this).closest('.tinti-galeria');
    bloco.find('.tinti-ids').val('');
    bloco.find('.tinti-miniaturas').empty();
  });
});

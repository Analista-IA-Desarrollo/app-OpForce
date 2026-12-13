<div class="row">
    <div class="col-row col-xs-12 col-md-12">
        <ul class="list-group">
            @include('nucleo.ui.list-group-item', [
                'label' => 'Descripción',
                'value' => null,
            ])
            @include('nucleo.ui.list-group-item', [
                'label' => 'Valor',
                'value' => null,
            ])
            @include('nucleo.ui.list-group-item', [
                'label' => 'Observaciones',
                'value' => null,
            ])
        </ul>
    </div>
</div>

<div class="btn-group btn-group-center" data-toggle="buttons">
    <label class="btn btn-danger">
        <input type="radio" id="rechazar" name="autorizar" value="0" /> RECHAZAR
        <i id="iconoRechazar" class="fas fa-check" style="display:none;"></i>
    </label> 
    <label class="btn btn-success active">
        <input type="radio" id="aprobar" name="autorizar" value="1" checked="checked" /> APROBAR 
        <i id="iconoAprobar" class="fas fa-check"></i>
    </label>
</div>

@push('scripts')
<script>
    $(function() {

        $('input[name="autorizar"]').change(function () {
            $('#iconoRechazar, #iconoAprobar').hide();
            $(this).next('i').show();
        });

        $('#pregModalAction').on('show.bs.modal', function (event) {
            var button = $(event.relatedTarget);
            if(button.hasClass('btn-authorize')){
                var items = $(this).find('.list-group-item');
                var td = button.closest('tr')

                items.each(function() {
                    var item = $(this);
                    let label = item.find('.item-label').text().replace(':','');
                    let value = td.find('.-'+label+'-').text().trim();
                    item.find('.item-value').text(value);
                });
            }
        });

        // Verificar si se debe abrir el modal para autorizar
        var urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('authorizeOrden')) {
            var ordentrabajo = urlParams.get('authorizeOrden');
            var btnAuthorize = $('.btn-authorize[data-id="'+ordentrabajo+'"]');
            if(btnAuthorize.length){
                setTimeout(function() {
                    btnAuthorize.trigger('click');
                }, 300);
            } else {
                toastr['warning']('No está disponible la orden '+ordentrabajo+' para autorizar.', 'No Hay Datos');
            }
        }

    });
</script>
@endpush
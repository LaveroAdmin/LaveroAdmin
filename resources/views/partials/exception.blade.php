@if($errors->hasBag('exception') && config('app.debug') == true)
    <?php $error = $errors->getBag('exception');?>
    <div class="alert alert-warning alert-dismissible">
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ trans('admin.close') }}"></button>
        <h4>
            <i class="icon icon-exclamation-triangle"></i>
            <i style="border-bottom: 1px dotted #fff;cursor: pointer;" title="{{ $error->first('type') }}" ondblclick="var f=this.innerHTML;this.innerHTML=this.title;this.title=f;">{{ class_basename($error->first('type')) }}</i>

            In <i title="{{ $error->first('file') }} line {{ $error->first('line') }}" style="border-bottom: 1px dotted #fff;cursor: pointer;" ondblclick="var f=this.innerHTML;this.innerHTML=this.title;this.title=f;">{{ basename($error->first('file')) }} line {{ $error->first('line') }}</i> :
        </h4>
        <p><a style="cursor: pointer;" onclick="document.querySelector('#lavero-admin-exception-trace').classList.toggle('d-none');"><i class="icon-angle-double-down"></i>&nbsp;&nbsp;{{ $error->first('message') }}</a></p>

        <p class="d-none" id="lavero-admin-exception-trace"><br>{!! nl2br(e($error->first('trace'))) !!}</p>
    </div>
@endif
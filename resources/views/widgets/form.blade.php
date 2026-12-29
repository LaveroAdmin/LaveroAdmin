<form {!! $attributes !!}>
    {!! $topPanels ?? '' !!}

    <div class="card-body fields-group">
        @foreach($fields as $field)
            {!! $field->render() !!}
        @endforeach
    </div>

    {!! $bottomPanels ?? '' !!}

    @if ($method != 'GET')
        <input type="hidden" name="_token" value="{{ csrf_token() }}">
    @endif

    <!-- /.box-body -->
    @if(count($buttons) > 0)
    <div class="card-footer">
        <div class="row g-0 w-100 align-items-center">
            <div class="col-md-{{$width['label']}} d-none d-md-block"></div>

            <div class="col-12 col-md-{{$width['field']}} d-flex flex-wrap align-items-center justify-content-between gap-2">
                @if(in_array('reset', $buttons))
                <div class="me-auto">
                    <button type="reset" class="btn btn-secondary">{{ trans('admin.reset') }}</button>
                </div>
                @endif

                @if(in_array('submit', $buttons))
                <div class="ms-auto">
                    <button type="submit" class="btn btn-info">{{ trans('admin.submit') }}</button>
                </div>
                @endif
            </div>
        </div>
    </div>
    @endif
</form>
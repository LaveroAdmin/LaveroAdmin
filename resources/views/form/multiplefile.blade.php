@include("admin::form._header")

        <div class="input-group">
                <input type="file" class="form-control {{$class}}" name="{{$name}}[]" {!! $attributes !!} />
                @isset($btn){!! $btn !!}@endisset
        </div>
        @isset($sortable)
        <input type="hidden" class="form-control {{$class}}_sort" name="{{ $sort_flag."[$name]" }}"/>
        @endisset

@include("admin::form._footer")

@extends('layouts.app') 
{{-- NOTE: Change 'layouts.app' to 'layouts.master' or whatever your main layout file is named --}}

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    
    <div class="card">
        <div class="card-header border-bottom mb-3">
            {{-- Spatie Translatable automatically picks the correct language --}}
            <h4 class="card-title m-0">{{ $page->title }}</h4>
        </div>
        
        <div class="card-body">
            {{-- 
               We use {!! !!} here because the content comes from TinyMCE 
               and contains HTML tags (like <p>, <b>, <img>). 
               Standard {{ }} would escape them and show raw code.
            --}}
            {!! $page->content !!}
        </div>
    </div>

</div>
@endsection
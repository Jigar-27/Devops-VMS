@extends('layouts.app')
{{-- NOTE: Ensure this matches your main layout name (e.g., layouts.master) --}}

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    
    <h4 class="fw-bold py-3 mb-4">
        <span class="text-muted fw-light">Pages /</span> Create New
    </h4>

    <div class="row">
        <div class="col-md-12">
            
            {{-- Success Message Alert --}}
            @if(session('success'))
                <div class="alert alert-success alert-dismissible" role="alert">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <div class="card mb-4">
                <h5 class="card-header">Page Details</h5>
                
                <div class="card-body">
                    <form action="{{ route('pages.store') }}" method="POST">
                        @csrf

                        {{-- Language Tabs --}}
                        <ul class="nav nav-pills mb-3" id="langTab" role="tablist">
                            <li class="nav-item">
                                <button class="nav-link active" id="en-tab" data-bs-toggle="tab" data-bs-target="#en" type="button" role="tab">
                                    English
                                </button>
                            </li>
                            <li class="nav-item">
                                <button class="nav-link" id="hi-tab" data-bs-toggle="tab" data-bs-target="#hi" type="button" role="tab">
                                    Hindi
                                </button>
                            </li>
                            <li class="nav-item">
                                <button class="nav-link" id="gu-tab" data-bs-toggle="tab" data-bs-target="#gu" type="button" role="tab">
                                    Gujarati
                                </button>
                            </li>
                        </ul>

                        <div class="tab-content p-0" id="langTabContent">
                            
                            {{-- English --}}
                            <div class="tab-pane fade show active" id="en" role="tabpanel">
                                <div class="mb-3">
                                    <label class="form-label">Page Title (EN)</label>
                                    <input type="text" class="form-control" name="title[en]" placeholder="Enter page title" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Content (EN)</label>
                                    <textarea name="content[en]" class="wysiwyg-editor"></textarea>
                                </div>
                            </div>

                            {{-- Hindi --}}
                            <div class="tab-pane fade" id="hi" role="tabpanel">
                                <div class="mb-3">
                                    <label class="form-label">Page Title (HI)</label>
                                    <input type="text" class="form-control" name="title[hi]" placeholder="पेज का शीर्षक दर्ज करें">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Content (HI)</label>
                                    <textarea name="content[hi]" class="wysiwyg-editor"></textarea>
                                </div>
                            </div>

                            {{-- Gujarati --}}
                            <div class="tab-pane fade" id="gu" role="tabpanel">
                                <div class="mb-3">
                                    <label class="form-label">Page Title (GU)</label>
                                    <input type="text" class="form-control" name="title[gu]" placeholder="પેજનું શીર્ષક દાખલ કરો">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Content (GU)</label>
                                    <textarea name="content[gu]" class="wysiwyg-editor"></textarea>
                                </div>
                            </div>

                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary me-2">Publish Page</button>
                            <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- TinyMCE --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.2/tinymce.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {

    const tinymceConfig = {
        selector: '.wysiwyg-editor',
        license_key: 'gpl',
        promotion: false,
        branding: false,
        height: 500,
        menubar: false,
        plugins: 'code table lists image link',
        toolbar: 'undo redo | blocks | bold italic | alignleft aligncenter alignright | bullist numlist | link image | table | code',
        skin: 'oxide',
        content_css: 'default'
    };

    tinymce.init(tinymceConfig);

    // Re-init TinyMCE on tab switch (Bootstrap fix)
    document.querySelectorAll('#langTab button').forEach(tab => {
        tab.addEventListener('shown.bs.tab', () => {
            tinymce.remove('.wysiwyg-editor');
            tinymce.init(tinymceConfig);
        });
    });

});
</script>
@endsection

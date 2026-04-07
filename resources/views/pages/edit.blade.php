@extends('layouts.app')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">

        <h4 class="fw-bold py-3 mb-4">
            <span class="text-muted fw-light">Pages /</span> Edit Page
        </h4>

        <div class="row">
            <div class="col-md-12">
                <div class="card mb-4">

                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            Edit: {{ $page->getTranslation('title', 'en') }}
                        </h5>

                        {{-- Delete Button --}}
                        <form action="{{ route('pages.destroy', $page->id) }}" method="POST"
                            onsubmit="return confirm('Are you sure you want to delete this page?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">
                                Delete Page
                            </button>
                        </form>
                    </div>

                    <div class="card-body">
                        <form action="{{ route('pages.update', $page->id) }}" method="POST">
                            @csrf
                            @method('PUT')

                            {{-- Language Tabs --}}
                            <ul class="nav nav-pills mb-3" id="langTab" role="tablist">
                                <li class="nav-item">
                                    <button class="nav-link active" id="en-tab" data-bs-toggle="tab" data-bs-target="#en"
                                        type="button">
                                        English
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button class="nav-link" id="hi-tab" data-bs-toggle="tab" data-bs-target="#hi"
                                        type="button">
                                        Hindi
                                    </button>
                                </li>
                                <li class="nav-item">
                                    <button class="nav-link" id="gu-tab" data-bs-toggle="tab" data-bs-target="#gu"
                                        type="button">
                                        Gujarati
                                    </button>
                                </li>
                            </ul>

                            <div class="tab-content p-0" id="langTabContent">

                                {{-- English --}}
                                <div class="tab-pane fade show active" id="en" role="tabpanel">
                                    <div class="mb-3">
                                        <label class="form-label">Page Title (EN)</label>
                                        <input type="text" class="form-control" name="title[en]"
                                            value="{{ old('title.en', $page->getTranslation('title', 'en')) }}" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Content (EN)</label>
                                        <textarea name="content[en]" class="wysiwyg-editor">
    {{ old('content.en', $page->getTranslation('content', 'en')) }}
                                        </textarea>
                                    </div>
                                </div>

                                {{-- Hindi --}}
                                <div class="tab-pane fade" id="hi" role="tabpanel">
                                    <div class="mb-3">
                                        <label class="form-label">Page Title (HI)</label>
                                        <input type="text" class="form-control" name="title[hi]"
                                            value="{{ old('title.hi', $page->getTranslation('title', 'hi', false)) }}">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Content (HI)</label>
                                        <textarea name="content[hi]" class="wysiwyg-editor">
    {{ old('content.hi', $page->getTranslation('content', 'hi', false)) }}
                                        </textarea>
                                    </div>
                                </div>

                                {{-- Gujarati --}}
                                <div class="tab-pane fade" id="gu" role="tabpanel">
                                    <div class="mb-3">
                                        <label class="form-label">Page Title (GU)</label>
                                        <input type="text" class="form-control" name="title[gu]"
                                            value="{{ old('title.gu', $page->getTranslation('title', 'gu', false)) }}">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Content (GU)</label>
                                        <textarea name="content[gu]" class="wysiwyg-editor">
    {{ old('content.gu', $page->getTranslation('content', 'gu', false)) }}
                                        </textarea>
                                    </div>
                                </div>

                            </div>

                            <div class="mt-4">
                                <button type="submit" class="btn btn-primary me-2">
                                    Update Page
                                </button>
                                <a href="{{ $page->url }}" class="btn btn-outline-secondary">
                                    Cancel
                                </a>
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

            // Fix TinyMCE + Bootstrap tabs
            document.querySelectorAll('#langTab button').forEach(tab => {
                tab.addEventListener('shown.bs.tab', () => {
                    tinymce.remove('.wysiwyg-editor');
                    tinymce.init(tinymceConfig);
                });
            });

        });
    </script>
@endsection
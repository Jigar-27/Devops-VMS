<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PageController extends Controller
{
    public function create()
    {
        return view('pages.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title.en' => 'required',
            'content.en' => 'required',

            'title.hi' => 'nullable',
            'content.hi' => 'nullable',

            'title.gu' => 'nullable',
            'content.gu' => 'nullable',
        ]);

        // ✅ Unicode-safe slug generation (Gujarati works!)
        foreach (['en', 'hi', 'gu'] as $locale) {
            $title = $request->input("title.$locale");

            if (!empty($title)) {
                $slug = Str::slug($title, '-');

                // 🔐 Safety: if slug becomes empty (Gujarati edge case)
                if ($slug === '') {
                    $slug = $title; // store raw Unicode text
                }

                $data['slug'][$locale] = $slug;
            }
        }

        Page::create($data);

        return redirect()->back()->with('success', 'Page created successfully!');
    }

    public function edit($id)
    {
        $page = Page::findOrFail($id);
        return view('pages.edit', compact('page'));
    }

    public function update(Request $request, $id)
    {
        $page = Page::findOrFail($id);

        $data = $request->validate([
            'title.en' => 'required',
            'content.en' => 'required',

            'title.hi' => 'nullable',
            'content.hi' => 'nullable',

            'title.gu' => 'nullable',
            'content.gu' => 'nullable',
        ]);

        foreach (['en', 'hi', 'gu'] as $locale) {
            $title = $request->input("title.$locale");

            if (!empty($title)) {
                $slug = Str::slug($title, '-');

                // 🔐 Safety: if slug becomes empty (Gujarati edge case)
                if ($slug === '') {
                    $slug = $title; // store raw Unicode text
                }

                $data['slug'][$locale] = $slug;
            }
        }

        $page->update($data);

        return redirect($page->url)
            ->with('success', 'Page updated successfully!');
    }

    public function destroy($id)
    {
        $page = Page::findOrFail($id);
        $page->delete();

        return redirect()->route('dashboard')
            ->with('success', 'Page moved to trash.');
    }

    public function show($slug = null)
    {
        if (!$slug) {
            abort(404);
        }

        $locale = app()->getLocale();

        $page = Page::where("slug->$locale", $slug)
            ->orWhere("slug->en", $slug) // fallback
            ->firstOrFail();

        return view('pages.show', compact('page'));
    }
}

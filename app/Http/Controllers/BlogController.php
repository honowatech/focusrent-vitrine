<?php

namespace App\Http\Controllers;

use App\Support\Blog;
use App\Support\Locales;
use Illuminate\Http\Response;

class BlogController extends Controller
{
    public function index()
    {
        return view('blog.index', [
            'posts' => Blog::all(),
            'featured' => Blog::featured(),
            'categories' => Blog::categories(),
            'category' => null,
        ]);
    }

    public function category(string $category)
    {
        if (app()->getLocale() !== config('blog.locale')) {
            return redirect(Locales::route('blog.category', ['category' => $category], config('blog.locale')), 301);
        }

        $current = Blog::category($category);
        abort_if($current === null, 404);

        return view('blog.index', [
            'posts' => Blog::inCategory($category),
            'featured' => null,
            'categories' => Blog::categories(),
            'category' => $current,
        ]);
    }

    public function show(string $slug)
    {
        // Les articles n'existent qu'en français : /en/blog/x renvoie vers /blog/x.
        if (app()->getLocale() !== config('blog.locale')) {
            return redirect(Blog::url($slug), 301);
        }

        $post = Blog::find($slug);
        abort_if($post === null, 404);

        return view('blog.show', [
            'post' => $post,
            'related' => Blog::related($post),
            'neighbours' => Blog::neighbours($post),
        ]);
    }

    public function feed(): Response
    {
        $previous = app()->getLocale();
        app()->setLocale((string) config('blog.locale', 'fr'));

        try {
            $xml = view('blog.feed', ['posts' => Blog::all()])->render();
        } finally {
            app()->setLocale($previous);
        }

        return response($xml, 200, [
            'Content-Type' => 'application/rss+xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}

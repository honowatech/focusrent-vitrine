<?php

namespace App\Http\Controllers;

use App\Support\ReleveExemple;

class PageController extends Controller
{
    public function home()
    {
        return view('index');
    }

    public function pricing()
    {
        return view('pricing');
    }

    public function about()
    {
        return view('about');
    }

    public function faq()
    {
        return view('faq');
    }

    public function contact()
    {
        return view('contact');
    }

    public function privacy()
    {
        return view('privacy');
    }

    public function terms()
    {
        return view('terms');
    }

    /** Exemple de relevé annuel des loyers, lu dans les fichiers publiés. */
    public function releve()
    {
        return view('releve', ['releve' => ReleveExemple::lire()]);
    }
}

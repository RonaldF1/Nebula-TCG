<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $categorias = Categoria::orderBy('nombre')->get();

        return view('home', compact('categorias'));
    }
}

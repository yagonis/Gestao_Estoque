<?php

namespace App\Http\Controllers;

use App\Http\Resources\SalesItemResource;
use App\Models\SalesItems;

class SalesItemController extends Controller
{
    public function index()
    {
        return SalesItemResource::collection(SalesItems::latest()->get());
    }

    public function show(SalesItems $item)
    {
        return new SalesItemResource($item);
    }
}

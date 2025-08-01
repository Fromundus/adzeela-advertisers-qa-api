<?php

namespace App\Http\Controllers;

use App\Models\Link;
use App\Services\LinkService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class LinkController extends Controller
{
    private $linkService;

    public function __construct(LinkService $linkService)
    {
        $this->linkService = $linkService;
    }

    public function index(Request $request)
    {
        return $this->linkService->getAllLinks($request);
    }

    public function getLinkById($id)
    {
        return $this->linkService->getLinkById($id);
    }

    public function store(Request $request)
    {
        try {
            $validatedData = $request->validate([
                'url' => 'nullable|url',
                'name' => 'nullable|string',
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 400);
        
        }

        return $this->linkService->createLink($validatedData);

    }

    public function update(Request $request, $id)
    {
        try {
            $validatedData = $request->validate([
                'url' => 'nullable|url',
                'name' => 'nullable|string',
            ]);
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->withInput();
        }

        return $this->linkService->updateLink($id, $validatedData);
    }

    public function destroy($id)
    {
        return $this->linkService->deleteLink($id);
    }
}
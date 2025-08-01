<?php

namespace App\Services;

use App\Models\Link;
use Illuminate\Support\Facades\Auth;

class LinkService
{
    protected $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    public function createLink(array $data): Link
    {
        $link = new Link($data);
        $link->created_by = Auth::id(); 
        $link->save();

        return $link;
    }

    public function updateLink($id, array $data): Link
    {
        $link = Link::find($id);

        $link->fill($data);
        $link->save();

        return $link;
    }

    public function deleteLink($id): void
    {
        $link = Link::find($id);

        $link->delete();
    }

    public function getAllLinks($request)
    {
        try {
        $user = Auth::user();
        if($user->created_by) {
            $userIds = $this->userService->getUserIdsByCreatedBy($user->created_by);
        } else {
            $userIds = $this->userService->getUserIdsByCreatedBy($user->id);
        }
                      
        $links = Link::where(function ($query) use ($user, $userIds) {
            $query->where('created_by', $user->id)
                ->orWhereIn('created_by', $userIds);
        
            if ($user->created_by !== null) {
                $query->orWhere('created_by', $user->created_by);
            }
        });

        $search = $request->search;
        $filter = $request->filter;

        $links = $links->when($search, function ($query, $search) {
            return $query->where('name', 'like', '%' . $search . '%');
        })
        ->when($filter, function ($query, $filter) {
            return $query->orderBy($filter, 'asc');
        })
        ->get();

        return response()->json($links);
    } catch (\Throwable $th) {
        return response()->json($th->getMessage());

    }
    }

    public function getLinkById(int $id): ?Link
    {
        return Link::find($id);
    }

}
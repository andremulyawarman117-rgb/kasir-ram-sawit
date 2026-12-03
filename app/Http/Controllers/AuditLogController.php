<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $r)
    {
        $model = $r->query('model');
        $user = $r->query('user_id');

        $data = AuditLog::with('user')
            ->when($model, fn ($q) => $q->where('model', $model))
            ->when($user, fn ($q) => $q->where('user_id', $user))
            ->latest('id')->paginate(40)->withQueryString();

        $modelList = AuditLog::whereNotNull('model')->distinct()->orderBy('model')->pluck('model');
        $users = User::dalamRam()->orderBy('name')->get();

        return view('auditlog.index', compact('data', 'model', 'user', 'modelList', 'users'));
    }
}

<?php

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Request;

class HealthController extends Controller
{
    public function index(Request $request): void
    {
        $this->json([
            'success' => true,
            'message' => 'AltsCollect API is operational.',
            'data'    => [
                'status' => 'ok',
            ],
        ]);
    }
}

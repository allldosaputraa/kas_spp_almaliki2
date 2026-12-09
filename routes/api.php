<?php

use App\Http\Controllers\WhatsappController;
use Illuminate\Support\Facades\Route;

// Endpoint Resmi Inbound Webhook WhatsApp Gateway (POST /api/webhook/whatsapp)
Route::post('/webhook/whatsapp', [WhatsappController::class, 'webhook'])->name('api.webhook.whatsapp');
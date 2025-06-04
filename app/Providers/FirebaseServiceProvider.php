<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Filament\Support\Facades\FilamentView;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

class FirebaseServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Register Firebase scripts and styles for Filament
        FilamentView::registerRenderHook(
            'panels::body.end',
            fn (): View => view('firebase.scripts'),
        );

        // Register FCM scripts for regular Laravel views
        view()->composer('*', function ($view) {
            if (config('firebase.fcm.enabled', true) && Auth::check()) {
                $view->with('firebaseConfig', [
                    'apiKey' => config('firebase.fcm.api_key'),
                    'authDomain' => config('firebase.fcm.auth_domain'),
                    'projectId' => config('firebase.fcm.project_id'),
                    'storageBucket' => config('firebase.fcm.storage_bucket'),
                    'messagingSenderId' => config('firebase.fcm.messaging_sender_id'),
                    'appId' => config('firebase.fcm.app_id'),
                    'measurementId' => config('firebase.fcm.measurement_id'),
                ]);
            }
        });
    }
}

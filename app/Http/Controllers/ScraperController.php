<?php

namespace App\Http\Controllers;

use App\Services\ScraperService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ScraperController extends Controller
{
    protected $scraperService;

    public function __construct(ScraperService $scraperService)
    {
        $this->scraperService = $scraperService;
    }

    /**
     * Initiate a web scraping job for a given query.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function scrape(Request $request)
    {
        try {
            $this->scraperService->startScraping($request->all());

            if (!$request->expectsJson()) {
                return back()->with('status', 'Scraping job queued. Results will appear as leads after processing.');
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Scraping job has been queued successfully. The results will be processed in the background.'
            ], 202);
        } catch (ValidationException $e) {
            if (!$request->expectsJson()) {
                return back()->withErrors($e->errors())->withInput();
            }

            return response()->json([
                'status' => 'error',
                'message' => 'Invalid input.',
                'errors' => $e->errors(),
            ], 422);
        }
    }
}

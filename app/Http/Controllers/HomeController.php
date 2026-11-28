<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\ContactSubmission;
use App\Models\Product;
use App\Models\SeoSetting;
use App\Models\SiteSetting;
use App\Support\HtmlSanitizer;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $featuredProducts = Product::with(['thumbnail', 'primaryImage.media', 'category', 'productColors'])
            ->active()
            ->featured()
            ->take(8)
            ->get();

        $bestsellerProducts = Product::with(['thumbnail', 'primaryImage.media', 'category', 'productColors'])
            ->active()
            ->bestseller()
            ->take(12)
            ->get();

        $latestProducts = Product::with(['thumbnail', 'primaryImage.media', 'category', 'productColors'])
            ->active()
            ->latest()
            ->take(8)
            ->get();

        $categories = Category::with('image')
            ->active()
            ->withCount('products')
            ->take(6)
            ->get();

        $banners = Banner::with(['image', 'mobileImage'])
            ->active()
            ->ordered()
            ->get();

        $seo = SeoSetting::getForPage('home');

        return view('pages.home', compact('featuredProducts', 'bestsellerProducts', 'latestProducts', 'categories', 'banners', 'seo'));
    }

    public function about()
    {
        $seo = SeoSetting::getForPage('about');
        return view('pages.about', compact('seo'));
    }

    public function contact()
    {
        $seo = SeoSetting::getForPage('contact');
        return view('pages.contact', compact('seo'));
    }

    public function submitContact(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|regex:/^[a-zA-Z\s]+$/',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|size:10|regex:/^[6-9][0-9]{9}$/',
            'subject' => 'nullable|string|max:255',
            'message' => 'required|string|max:5000',
        ], [
            'name.regex' => 'Name should contain only letters and spaces.',
            // 'phone.regex' => 'Phone number must start with 6,7, 8, or 9 and be 10 digits..',
            'phone.size' => 'Phone number must be exactly 10 digits.',
        ]);

        ContactSubmission::create($validated);

        return redirect()->route('contact')->with('success', 'Thank you for your message! We will get back to you soon.');
    }

    public function subscribeNewsletter(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:255',
        ]);

        // For now, just return back with success message
        // In production, you'd save to database or send to email service
        return back()->with('success', 'Thank you for subscribing! You will receive updates on our latest collections.');
    }

    public function latestCollections()
    {
        $categories = Category::with('image')
            ->active()
            ->withCount('products')
            ->get();

        $seo = SeoSetting::getForPage('latest-collections');

        return view('pages.latest-collections', compact('categories', 'seo'));
    }

    public function terms()
    {
        $seo = SeoSetting::getForPage('terms');
        $policyHtml = $this->policyHtml('policy_terms');
        return view('pages.terms', compact('seo', 'policyHtml'));
    }

    public function privacy()
    {
        $seo = SeoSetting::getForPage('privacy');
        $policyHtml = $this->policyHtml('policy_privacy');
        return view('pages.privacy', compact('seo', 'policyHtml'));
    }

    public function returnPolicy()
    {
        $seo = SeoSetting::getForPage('return-policy');
        $policyHtml = $this->policyHtml('policy_refund');
        return view('pages.return-policy', compact('seo', 'policyHtml'));
    }

    /**
     * Admin-edited policy HTML, sanitized; null when not set so the page
     * falls back to its default content.
     */
    private function policyHtml(string $key): ?string
    {
        $html = HtmlSanitizer::clean(SiteSetting::get($key));

        return trim(strip_tags($html)) === '' ? null : $html;
    }
}

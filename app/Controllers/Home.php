<?php

namespace App\Controllers;

use App\Models\BlogModel;
use App\Models\HeroSlideModel;
use App\Models\ServiceModel;
use App\Models\TeamModel;
use App\Models\TestimonialModel;
use App\Models\ToolModel;

class Home extends BaseController
{
    public function index(): string
    {
        $heroSlides = (new HeroSlideModel())->active();
        if ($heroSlides === []) {
            $heroSlides[] = [
                'title_highlight' => 'UNLEASH',
                'title_gradient'  => 'DARK POTENTIAL',
                'subtitle'        => 'Unlocking world-class digital experiences through minimalist dark engineering and premium aesthetics.',
                'tagline'         => 'CORE INNOVATION',
                'accent_color'    => '#3b82f6',
                'btn1_text'       => 'START A PROJECT',
                'btn1_url'        => 'pages/contact',
            ];
        }

        $content = view('home', [
            'heroSlides'       => array_slice($heroSlides, 0, 5),
            'services'         => (new ServiceModel())->active(6),
            'recentBlogs'      => (new BlogModel())->published(3),
            'homeTeamMembers'  => (new TeamModel())->active(4),
            'homeTestimonials' => (new TestimonialModel())->active(6),
            'homeTools'        => (new ToolModel())->active(3),
        ]);

        return view('layouts/main', [
            'page'      => 'home',
            'pageTitle' => (string) setting('site_tagline', 'Your Success is Our Mission'),
            'pageCss'   => 'home.css',
            'content'   => $content,
        ]);
    }
}

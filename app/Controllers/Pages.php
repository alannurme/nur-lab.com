<?php

namespace App\Controllers;

use App\Models\BlogModel;
use App\Models\ServiceModel;
use App\Models\TeamModel;
use App\Models\ToolModel;

class Pages extends BaseController
{
    public function services(): string
    {
        $allServices = (new ServiceModel())->active(200);
        $grouped     = [];
        foreach ($allServices as $service) {
            $cat = $service['category'] ?: 'Other Services';
            $grouped[$cat][] = $service;
        }

        return $this->render('services', 'Our Services', view('pages/services', [
            'groupedServices' => $grouped,
        ]), 'services.css');
    }

    public function service(string $slugOrId): string
    {
        $service = (new ServiceModel())->findBySlugOrId($slugOrId);
        if (! $service) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->render('services', (string) $service['title'], view('pages/service_detail', [
            'service' => $service,
        ]));
    }

    public function tools(): string
    {
        $allTools = (new ToolModel())->active(200);
        $grouped  = [];
        foreach ($allTools as $tool) {
            $cat = $tool['category'] ?: 'General Tools';
            $grouped[$cat][] = $tool;
        }

        return $this->render('tools', 'Free Tools', view('pages/tools', [
            'groupedTools' => $grouped,
        ]));
    }

    public function tool(string $slugOrId): string
    {
        $tool = (new ToolModel())->findBySlugOrId($slugOrId);
        if (! $tool) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->render('tools', (string) $tool['title'], view('pages/tool_detail', [
            'tool' => $tool,
        ]));
    }

    public function blogs(): string
    {
        $blogs = (new BlogModel())->published(30);

        return $this->render('blogs', 'Insights & News', view('pages/blogs', [
            'blogs' => $blogs,
        ]));
    }

    public function blog(string $slug): string
    {
        $blog = (new BlogModel())->findBySlug($slug);
        if (! $blog) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->render('blogs', (string) $blog['title'], view('pages/blog_detail', [
            'blog' => $blog,
        ]));
    }

    public function team(): string
    {
        $members = (new TeamModel())->active(50);

        return $this->render('team', 'Our Team', view('pages/team', [
            'members' => $members,
        ]));
    }

    public function about(): string
    {
        return $this->render('about', 'About Us', view('pages/simple_page', [
            'title'    => 'About Us',
            'subtitle' => setting('site_tagline', 'Your Success is Our Mission'),
            'body'     => setting('about_content', 'NUR LAB is a premier digital solution partner & software agency.'),
        ]));
    }

    public function pricing(): string
    {
        $services = (new ServiceModel())->active(50);

        return $this->render('pricing', 'Pricing', view('pages/pricing', [
            'services' => $services,
        ]));
    }

    public function contact(): string
    {
        return $this->render('contact', 'Contact Us', view('pages/contact'));
    }

    private function render(string $page, string $title, string $content, string $pageCss = ''): string
    {
        return view('layouts/main', [
            'page'      => $page,
            'pageTitle' => $title,
            'pageCss'   => $pageCss,
            'content'   => $content,
        ]);
    }
}

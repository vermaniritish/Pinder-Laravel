<?php

namespace App\Services\Chatbot;

use App\Models\Admin\Pages;
use App\Models\Admin\Settings;
use App\Models\Admin\Shops;

/**
 * Help topics, read live from the website pages.
 */
class HelpService
{
    /** Pages with fewer headings than this are shown whole, longer ones as a list of headings */
    const MIN_SECTIONS = 3;

    /** Slug in the pages table => public address, in the order shown to customers */
    const PAGES = [
        'about-us' => '/about-us',
        'delivery-information' => '/page/delivery-information',
        'return-policy' => '/page/return-policy',
        'faqs' => '/page/faqs',
        'privacy-policy' => '/page/privacy-policy',
        'terms-conditions' => '/page/terms-conditions',
    ];

    /** Words customers use that the pages do not, only used for searching */
    const KEYWORDS = [
        'about-us' => 'who company business history',
    ];

    public function topics()
    {
        $pages = Pages::whereIn('slug', array_keys(self::PAGES))->where('status', 1)->get()->keyBy('slug');
        $topics = [];
        foreach (self::PAGES as $slug => $path) {
            if ($page = $pages->get($slug)) {
                $topics[] = ['title' => $page->title, 'url' => url($path), 'keywords' => self::KEYWORDS[$slug] ?? ''] + $this->split($page->description);
            }
        }
        $topics[] = $this->contact();

        return $topics;
    }

    private function contact()
    {
        $lines = [];
        foreach (['Phone' => 'hotline_number', 'Email' => 'company_email', 'Hours' => 'business_hours'] as $label => $key) {
            if ($value = Settings::get($key)) {
                $lines[] = $label . ': ' . $value;
            }
        }
        // The same shops as the contact page
        $shops = Shops::select(['name', 'address'])->where('status', 1)->whereIn('id', [1, 2, 3])->get();
        foreach ($shops as $shop) {
            $lines[] = "\n" . $shop->name . "\n" . $this->clean($shop->address);
        }

        return ['title' => 'Contact Us', 'url' => route('contactUs'), 'keywords' => 'phone number email address shop location opening hours', 'text' => trim(implode("\n", $lines)), 'sections' => []];
    }

    /**
     * Editor HTML to plain text, split at headings and at paragraphs that start with a bold line.
     */
    private function split($html)
    {
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8"><body><div>' . $html . '</div></body>');
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $parts = [['title' => '', 'text' => []]];
        $this->read($document->getElementsByTagName('body')->item(0), $parts);
        $parts = array_map(function ($part) {
            return ['title' => $part['title'], 'text' => implode("\n\n", $part['text'])];
        }, $parts);

        $intro = array_shift($parts)['text'];
        $sections = array_values(array_filter($parts, function ($part) {
            return $part['text'] !== '';
        }));
        if (count($sections) < self::MIN_SECTIONS) {
            foreach ($sections as $section) {
                $intro .= "\n\n" . $section['title'] . "\n" . $section['text'];
            }
            $sections = [];
        }

        return ['text' => trim($intro), 'sections' => $sections];
    }

    private function read(\DOMNode $parent, array &$parts)
    {
        foreach ($parent->childNodes as $node) {
            if ($node instanceof \DOMElement && in_array($node->nodeName, ['div', 'section', 'article'])) {
                $this->read($node, $parts);
                continue;
            }

            $text = $this->clean($this->text($node));
            if ($text === '') {
                continue;
            }
            if (preg_match('/^h[1-6]$/', $node->nodeName)) {
                $parts[] = ['title' => str_replace("\n", ' ', $text), 'text' => []];
                continue;
            }
            if ($node->nodeName === 'p' && $this->startsBold($node)) {
                [$title, $text] = array_pad(explode("\n", $text, 2), 2, '');
                $parts[] = ['title' => $title, 'text' => []];
            }
            if ($text !== '') {
                $parts[count($parts) - 1]['text'][] = trim($text);
            }
        }
    }

    private function startsBold(\DOMNode $node)
    {
        foreach ($node->childNodes as $child) {
            if ($this->clean($child->textContent) !== '') {
                return in_array($child->nodeName, ['strong', 'b']);
            }
        }

        return false;
    }

    private function text(\DOMNode $node)
    {
        if ($node instanceof \DOMText) {
            return preg_replace('/\s+/u', ' ', $node->nodeValue);
        }
        if ($node->nodeName === 'br') {
            return "\n";
        }
        if (in_array($node->nodeName, ['script', 'style']) || !$node->hasChildNodes()) {
            return '';
        }
        $text = '';
        foreach ($node->childNodes as $child) {
            $text .= $this->text($child);
        }

        return $node->nodeName === 'li' ? "\n• " . trim($text) : (in_array($node->nodeName, ['p', 'tr']) ? $text . "\n" : $text);
    }

    /** Tidy spaces, keep line breaks */
    private function clean($text)
    {
        $lines = array_map(function ($line) {
            return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $line));
        }, preg_split('/\R/u', (string) $text));

        return trim(preg_replace('/\n{3,}/', "\n\n", implode("\n", $lines)));
    }
}

<?php

namespace App\Services\Chatbot;

/**
 * Finds the help text that best fits a customer's question. Plain word matching, so it can
 * only ever answer with text that is on the website pages.
 */
class HelpSearch
{
    const SUGGESTIONS = 4;

    /** The best text must cover at least this share of the important words */
    const MIN_COVERAGE = 0.5;

    const STOP_WORDS = 'a about am an and any anything are as at back be been but buy by can could did do does doing for from get give go got had has have having hello help hi how i if in into is it item items its just know let like may me much my need no not of on one or our please pls product products sell should so some something tell take tell than thanks thank that the their them then there these they this those to today u up us use want was we were what when where which why will with would you your';

    /** Customers and pages often use different words for the same thing */
    const SYNONYMS = [
        ['delivery', 'deliver', 'shipping', 'ship', 'postage', 'courier', 'dispatch', 'parcel'],
        ['charge', 'cost', 'price', 'fee'],
        ['pay', 'payment', 'paypal', 'card'],
        ['security', 'secure', 'safe', 'protect'],
        ['track', 'tracking', 'trace'],
        ['phone', 'telephone', 'call', 'mobile'],
        ['email', 'mail'],
        ['hours', 'open', 'opening', 'close', 'closed', 'timing'],
        ['address', 'location', 'located', 'shop', 'store', 'branch'],
        ['contact', 'reach', 'speak', 'talk'],
        ['size', 'sizing', 'measurement', 'fit'],
        ['customise', 'customize', 'customised', 'customisation', 'customization', 'personalise', 'personalised', 'logo', 'embroidery', 'embroidered', 'print', 'printed'],
        ['discount', 'bulk', 'offer', 'wholesale'],
        ['lead', 'long', 'quick', 'quickly', 'fast', 'days'],
        ['warranty', 'guarantee'],
        ['faulty', 'broken', 'damaged', 'wrong'],
        ['return', 'refund', 'exchange', 'money'],
        ['privacy', 'personal', 'data', 'gdpr', 'information'],
        ['company', 'business', 'history'],
        ['delete', 'erase', 'remove'],
    ];

    public function search($question, array $topics)
    {
        $passages = $this->passages($topics);
        $terms = $this->terms($question, $passages);
        // Questions about one order are answered by the order tracker, not by a page
        $findOrder = preg_match('/\b(track|trace|status)\b|\bwhere\b.{0,20}\b(order|parcel|package|delivery)\b/i', $question);

        $found = [];
        foreach ($passages as $passage) {
            [$score, $coverage] = $this->score($terms, $passage);
            if ($score > 0) {
                $found[] = ['score' => $score, 'coverage' => $coverage, 'item' => $passage['item']];
            }
        }
        usort($found, function ($a, $b) {
            return $b['score'] <=> $a['score'];
        });

        $best = $found[0]['score'] ?? 0;
        $answer = !$findOrder && $found && $found[0]['coverage'] >= self::MIN_COVERAGE ? array_shift($found)['item'] : null;

        // Leave out texts that hardly fit
        $found = array_filter($found, function ($match) use ($best) {
            return $match['score'] >= $best * 0.2;
        });

        return [
            'answer' => $answer,
            'suggestions' => array_column(array_slice($found, 0, self::SUGGESTIONS), 'item'),
            'find_order' => (bool) $findOrder,
            'orders' => (bool) preg_match('/\b(orders?|parcel|package)\b/i', $question),
            'uniforms' => (bool) preg_match('/\b(schools?|uniforms?)\b/i', $question),
        ];
    }

    private function passages(array $topics)
    {
        $passages = [];
        foreach ($topics as $topic) {
            foreach ($topic['sections'] ?: [['title' => $topic['title'], 'text' => $topic['text']]] as $part) {
                // Contact details inside other pages, the Contact Us topic answers these
                if ($topic['sections'] && strtolower($part['title']) === 'contact') {
                    continue;
                }
                $passages[] = [
                    'title' => $this->words($part['title'] . ' ' . ($topic['keywords'] ?? '')),
                    'topic' => $this->words($topic['title']),
                    'text' => $this->words($part['text']),
                    'item' => $part + ['topic' => $topic['title'], 'url' => $topic['url']],
                ];
            }
        }

        return $passages;
    }

    /** The important words of the question, each with its synonyms and how rare it is on the pages */
    private function terms($question, array $passages)
    {
        $known = [];
        foreach ($passages as $passage) {
            foreach (array_unique(array_merge($passage['title'], $passage['topic'], $passage['text'])) as $word) {
                $known[$word] = ($known[$word] ?? 0) + 1;
            }
        }

        $groups = array_map(function ($group) {
            return array_unique(array_map([$this, 'stem'], $group));
        }, self::SYNONYMS);
        $vocabulary = array_unique(array_merge(array_map('strval', array_keys($known)), ...$groups));

        $terms = [];
        foreach (array_slice($this->words($question), 0, 20) as $word) {
            $word = $this->correct($word, $vocabulary);
            $same = [];
            foreach ($groups as $group) {
                if (in_array($word, $group, true)) {
                    $same = $group;
                    $word = $group[0];
                    break;
                }
            }
            $words = array_unique(array_merge([$word], $same));
            $pages = 0;
            foreach ($passages as $passage) {
                $pages += array_intersect($words, $passage['title']) || array_intersect($words, $passage['text']) ? 1 : 0;
            }
            $terms[$word] = ['words' => $words, 'weight' => log(1 + count($passages) / (1 + $pages))];
        }

        return $terms;
    }

    private function score(array $terms, array $passage)
    {
        $score = $total = $covered = 0;
        foreach ($terms as $term) {
            $total += $term['weight'];
            $points = 0;
            if (array_intersect($term['words'], $passage['title'])) {
                $points += 3;
            }
            if (array_intersect($term['words'], $passage['topic'])) {
                $points += 1;
            }
            if ($count = count(array_intersect($passage['text'], $term['words']))) {
                // Often used in a short text means the text is really about it
                $points += 1 + min(2, 40 * $count / (40 + count($passage['text'])));
            }
            if ($points) {
                $covered += $term['weight'];
                $score += $points * $term['weight'];
            }
        }

        return $total > 0 ? [$score * $covered / $total, $covered / $total] : [0, 0];
    }

    private function words($text)
    {
        static $stop;
        $stop = $stop ?: array_flip(explode(' ', self::STOP_WORDS));
        $text = str_replace(['’', "'"], '', mb_strtolower((string) $text));
        preg_match_all('/[\p{L}\p{N}]{2,}/u', $text, $match);

        return array_values(array_map([$this, 'stem'], array_filter($match[0], function ($word) use ($stop) {
            return !isset($stop[$word]);
        })));
    }

    private function stem($word)
    {
        foreach (['ing', 'ies', 'ied', 'ed', 'es', 's', 'e', 'y'] as $end) {
            if (strlen($word) - strlen($end) >= 3 && substr($word, -strlen($end)) === $end && !preg_match('/ss$/', $word)) {
                return substr($word, 0, -strlen($end));
            }
        }

        return $word;
    }

    /** Small typing mistakes, such as "delivry" */
    private function correct($word, array $vocabulary)
    {
        if (strlen($word) < 4 || in_array($word, $vocabulary, true)) {
            return $word;
        }
        $best = $word;
        $limit = strlen($word) >= 8 ? 2 : 1;
        foreach ($vocabulary as $known) {
            if (strlen($known) >= 4 && $known[0] === $word[0] && ($distance = levenshtein($word, $known)) <= $limit) {
                $best = $known;
                $limit = $distance - 1;
            }
        }

        return $best;
    }
}

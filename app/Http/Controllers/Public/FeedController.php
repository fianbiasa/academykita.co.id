<?php

/**
 * academykita.co.id — PT Kompetensi Indonesia Training Academy (KITA)
 *
 * @copyright 2026 Jowtech (https://jowtech.my.id)
 * @license   Proprietary — dilisensikan kepada PT Kompetensi Indonesia Training Academy
 */

namespace App\Http\Controllers\Public;

use App\Modules\Content\Models\Post;
use App\Modules\Platform\Contracts\SettingStore;
use Illuminate\Http\Response;

class FeedController
{
    public function __construct(private readonly SettingStore $settings) {}

    public function __invoke(): Response
    {
        $posts = Post::live()
            ->with('author:id,name')
            ->latest('published_at')
            ->limit(30)
            ->get();

        $items = $posts->map(fn (Post $post): string => sprintf(
            "        <item>\n"
            ."            <title>%s</title>\n"
            ."            <link>%s</link>\n"
            ."            <guid isPermaLink=\"true\">%s</guid>\n"
            ."            <pubDate>%s</pubDate>\n"
            ."            <author>%s</author>\n"
            ."            <description>%s</description>\n"
            .'        </item>',
            htmlspecialchars($post->title, ENT_XML1),
            $url = route('blog.show', $post->slug),
            $url,
            $post->published_at?->toRfc2822String() ?? '',
            htmlspecialchars($post->author->name, ENT_XML1),
            htmlspecialchars($post->excerpt ?? '', ENT_XML1),
        ))->implode("\n");

        $xml = sprintf(
            "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
            ."<rss version=\"2.0\">\n"
            ."    <channel>\n"
            ."        <title>%s — Blog</title>\n"
            ."        <link>%s</link>\n"
            ."        <description>%s</description>\n"
            ."        <language>id-ID</language>\n"
            ."%s\n"
            ."    </channel>\n"
            .'</rss>',
            htmlspecialchars((string) $this->settings->get('company.name'), ENT_XML1),
            route('blog.index'),
            htmlspecialchars((string) $this->settings->get('seo.description'), ENT_XML1),
            $items,
        );

        return response($xml, 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }
}

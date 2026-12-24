<?php

namespace App\Console\Commands;

use App\Support\TemplateConverter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ConvertFrontTemplateCommand extends Command
{
    protected $signature = 'front:convert-template';

    protected $description = 'Convert Crafto HTML templates into Blade partials and pages';

    public function handle(): int
    {
        $sourcePath = resource_path('views');
        $targetPath = resource_path('views/front');

        $pages = [
            'home' => 'demo-gym-and-fitness.html',
            'about' => 'demo-gym-and-fitness-about.html',
            'classes' => 'demo-gym-and-fitness-classes.html',
            'schedule' => 'demo-gym-and-fitness-schedule.html',
            'package' => 'demo-gym-and-fitness-package.html',
            'trainer' => 'demo-gym-and-fitness-trainer.html',
            'contact' => 'demo-gym-and-fitness-contact.html',
        ];

        $referenceFile = $sourcePath.'/demo-gym-and-fitness-about.html';
        $reference = File::get($referenceFile);

        $header = TemplateConverter::convert(
            TemplateConverter::extractBetween($reference, '<!-- start header -->', '<!-- start hamburger menu -->')
        );

        $navbar = TemplateConverter::convert(
            TemplateConverter::extractBetween($reference, '<!-- start hamburger menu -->', '<!-- end header -->')
        );

        $footer = TemplateConverter::convert(
            TemplateConverter::extractBetween($reference, '<!-- start footer -->', '<!-- end footer -->')
        );

        $this->writePartial($targetPath.'/partials/header.blade.php', $header);
        $this->writePartial($targetPath.'/partials/navbar.blade.php', $navbar);
        $this->writePartial($targetPath.'/partials/footer.blade.php', $footer);

        $homeReference = File::get($sourcePath.'/demo-gym-and-fitness.html');
        $homeFooter = TemplateConverter::convert(
            TemplateConverter::extractBetween($homeReference, '<!-- start footer -->', '<!-- end footer -->')
        );
        $this->writePartial($targetPath.'/partials/footer-home.blade.php', $homeFooter);

        foreach ($pages as $name => $file) {
            $content = File::get($sourcePath.'/'.$file);
            $pageContent = TemplateConverter::convert(
                TemplateConverter::extractBetween($content, '<!-- end header -->', '<!-- start footer -->')
            );

            $blade = "@extends('front.layouts.app')\n\n@section('content')\n{$pageContent}\n@endsection\n";

            if ($name === 'home') {
                $revolutionStyles = TemplateConverter::convert(
                    TemplateConverter::extractBetween($content, '<!-- slider revolution CSS files -->', '<!-- style sheets and font icons -->')
                );

                $revolutionScripts = TemplateConverter::convert(
                    TemplateConverter::extractBetween($content, '<!-- Slider\'s main "init" script -->', '<script type="text/javascript" src="js/main.js"></script>')
                );

                $blade .= "\n@push('styles')\n{$revolutionStyles}\n@endpush\n\n@push('scripts')\n{$revolutionScripts}\n@endpush\n";
            }

            File::ensureDirectoryExists($targetPath.'/pages');
            File::put($targetPath.'/pages/'.$name.'.blade.php', $blade);
            $this->info("Converted {$file} -> front/pages/{$name}.blade.php");
        }

        $this->info('Template conversion completed.');

        return self::SUCCESS;
    }

    private function writePartial(string $path, string $content): void
    {
        File::ensureDirectoryExists(dirname($path));
        File::put($path, trim($content)."\n");
        $this->info('Wrote '.str_replace(resource_path('views/'), '', $path));
    }
}

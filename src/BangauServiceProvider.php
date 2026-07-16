<?php

namespace Bangau\LaravelMail;

use Bangau\LaravelMail\Http\HttpApiClient;
use Illuminate\Mail\MailManager;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;
use Symfony\Component\Mailer\Transport\TransportInterface;

final class BangauServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/bangau.php', 'bangau');
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/bangau.php' => config_path('bangau.php'),
        ], 'bangau-config');

        $this->app->afterResolving(MailManager::class, function (MailManager $manager): void {
            $manager->extend('bangau', function (array $mailerConfig) use ($manager): BangauTransport {
                $config = array_merge(config('bangau'), $mailerConfig);
                $endpoint = trim((string) ($config['endpoint'] ?? ''));
                $apiKey = trim((string) ($config['api_key'] ?? ''));

                if ($endpoint === '' || $apiKey === '') {
                    throw new InvalidArgumentException('Bangau mailer requires endpoint and api_key.');
                }

                return new BangauTransport(
                    new HttpApiClient(
                        $endpoint,
                        $apiKey,
                        max(1, (int) ($config['timeout'] ?? 15)),
                        (bool) ($config['allow_insecure_endpoint'] ?? false),
                    ),
                    new PayloadFactory($config['sender'] ?? null, (string) ($config['source'] ?? 'LARAVEL_MAIL')),
                    $this->fallbackTransport($manager, $config),
                );
            });
        });
    }

    /** @param array<string, mixed> $config */
    private function fallbackTransport(MailManager $manager, array $config): ?TransportInterface
    {
        if (empty($config['fallback_on_failure']) || empty($config['fallback_mailer'])) {
            return null;
        }

        $name = (string) $config['fallback_mailer'];
        if ($name === 'bangau') {
            throw new InvalidArgumentException('Bangau fallback_mailer cannot be bangau.');
        }

        $fallbackConfig = config("mail.mailers.{$name}");
        if (!is_array($fallbackConfig)) {
            throw new InvalidArgumentException("Bangau fallback mailer [{$name}] is not configured.");
        }

        return $manager->createSymfonyTransport($fallbackConfig);
    }
}

<?php

namespace App\Mailer;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransportFactory;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;
use Symfony\Component\Mailer\Transport\TransportFactoryInterface;
use Symfony\Component\Mailer\Transport\TransportInterface;

#[AutoconfigureTag('mailer.transport_factory', ['priority' => 100])]
final readonly class ProjectCaSmtpTransportFactory implements TransportFactoryInterface
{
    public function __construct(
        #[Autowire(service: 'mailer.transport_factory.smtp')]
        private EsmtpTransportFactory $smtpTransportFactory,
        #[Autowire('%kernel.project_dir%')]
        private string $projectDir,
    ) {
    }

    public function create(Dsn $dsn): TransportInterface
    {
        $transport = $this->smtpTransportFactory->create($dsn);
        if (!$transport instanceof EsmtpTransport) {
            throw new \LogicException('The project CA can only be applied to an SMTP transport.');
        }

        $stream = $transport->getStream();
        if (!$stream instanceof SocketStream) {
            throw new \LogicException('The project CA can only be applied to an SMTP socket stream.');
        }

        $caFile = $this->projectDir . '/certs/sportludique-root.crt';
        if (!is_file($caFile)) {
            throw new \RuntimeException(sprintf('The SMTP CA certificate was not found at "%s".', $caFile));
        }

        $options = $stream->getStreamOptions();
        $options['ssl'] = array_replace($options['ssl'] ?? [], [
            'cafile' => $caFile,
            'verify_peer' => true,
            'verify_peer_name' => true,
        ]);
        $stream->setStreamOptions($options);

        return $transport;
    }

    public function supports(Dsn $dsn): bool
    {
        return in_array($dsn->getScheme(), ['smtp', 'smtps'], true);
    }
}

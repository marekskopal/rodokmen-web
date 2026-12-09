<?php

declare(strict_types=1);

namespace Rodokmen\Site\Controller;

use Laminas\Diactoros\Response;
use Laminas\Diactoros\Response\TextResponse;
use Laminas\Diactoros\Stream;
use League\Route\Http\Exception\NotFoundException;
use MarekSkopal\Router\Attribute\RouteGet;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Rodokmen\Site\Data\Model\Person;
use Rodokmen\Site\Data\Repository;
use Rodokmen\Site\View\Poster\Pdf\PdfColor;
use Rodokmen\Site\View\Poster\Pdf\PdfException;
use Rodokmen\Site\View\Poster\Pdf\PdfOptions;
use Rodokmen\Site\View\Poster\Pdf\PdfTools;
use Rodokmen\Site\View\Poster\Pdf\PosterPdf;
use Rodokmen\Site\View\Poster\Poster;
use Rodokmen\Site\View\Poster\PosterHeading;
use Rodokmen\Site\View\Poster\PosterOptions;
use Rodokmen\Site\View\View;

/**
 * Large-format poster of a person's ancestors (A4 … A0) for printing or saving as PDF in the browser.
 */
final readonly class PosterController
{
	public function __construct(
		private Repository $repository,
		private View $view,
		private Poster $poster,
		private PosterHeading $heading,
		private PosterPdf $pdf,
		private PdfTools $pdfTools,
		private LoggerInterface $logger,
	) {
	}

	/**
	 * ?rozvrzeni=vejir|pulvejir|strom|strom-vpravo|maleny-strom, ?format=a4…a0, ?orientace=na-sirku|na-vysku, ?generace=N,
	 * ?styl=jednoduchy|historicky, ?nadpis=…, ?potomci=<slug> (painted tree, PosterOptions::$descendant), ?casti=1 with the placements (PosterParts::Places)
	 * and the ticked parts (PosterParts::Names), ?dopsat=1 (unknown years as room to write them in, PosterOptions::$blanks),
	 * ?bez-otazniku=1 (names without "(?)", PosterOptions::$hideUncertain)
	 *
	 * @param array<string, string> $args
	 */
	#[RouteGet('/predci/{slug}/plakat')]
	public function poster(ServerRequestInterface $request, array $args): ResponseInterface
	{
		$person = $this->person($args);
		$available = $this->poster->availableDepth($person);
		$query = $request->getQueryParams();
		$options = PosterOptions::fromQuery($query, $available);
		// Without a chosen number of generations, the most that stay readable on the chosen paper.
		$readable = $this->poster->readable($person, $options->withDepth($available));
		$auto = !PosterOptions::hasDepth($query);
		if ($auto) {
			$options = $options->withDepth($readable->depth);
		}

		return $this->view->page('poster', [
			'title' => 'Plakát předků – ' . $person->name,
			'nav' => 'explorer',
			'wide' => true,
			'person' => $person,
			'heading' => $this->heading->of($person),
			'descendants' => $this->poster->descendantChoices($person),
			'options' => $options,
			'available' => $available,
			'readable' => $readable->depth,
			'auto' => $auto,
			'sheet' => $auto ? $readable : $this->poster->render($person, $options),
			'pdfTools' => $this->pdfTools,
			'pdfColors' => PdfColor::cases(),
		]);
	}

	/**
	 * The same poster as an SVG file with the fonts inside, for a print shop or further editing.
	 *
	 * @param array<string, string> $args
	 */
	#[RouteGet('/predci/{slug}/plakat.svg')]
	public function download(ServerRequestInterface $request, array $args): ResponseInterface
	{
		$person = $this->person($args);
		$options = $this->fileOptions($request, $person);
		$svg = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . $this->poster->render($person, $options, standalone: true)->svg;

		return new TextResponse($svg, 200, [
			'Content-Type' => 'image/svg+xml; charset=utf-8',
			'Content-Disposition' => sprintf('attachment; filename="%s.svg"', $this->fileName($person)),
		]);
	}

	/**
	 * The same poster as a PDF for a print shop, made on the server (PosterPdf): ?barvy=cmyk|rgb, ?spadavka=1,
	 * ?znacky=1 (PdfOptions) next to the poster's choices. 503 when the server lacks the programs for it.
	 *
	 * @param array<string, string> $args
	 */
	#[RouteGet('/predci/{slug}/plakat.pdf')]
	public function pdf(ServerRequestInterface $request, array $args): ResponseInterface
	{
		$person = $this->person($args);
		$options = $this->fileOptions($request, $person);
		$pdf = PdfOptions::fromQuery($request->getQueryParams(), $this->pdfTools->canCmyk() ? PdfColor::Cmyk : PdfColor::Rgb);
		if (!$this->pdfTools->supports($pdf)) {
			return new TextResponse('Tento server takové PDF vytvořit neumí (chybí mu rsvg-convert, Ghostscript nebo profil CMYK).', 503);
		}

		try {
			$content = $this->pdf->make($person, $options, $pdf, $options->title !== '' ? $options->title : $this->heading->of($person));
		} catch (PdfException $exception) {
			$this->logger->error('Poster PDF failed: ' . $exception->getMessage());

			return new TextResponse('PDF se nepodařilo vytvořit. Zkuste to prosím znovu, případně s menším papírem.', 500);
		}

		$body = new Stream('php://temp', 'wb+');
		$body->write($content);
		$body->rewind();

		return new Response($body, 200, [
			'Content-Type' => 'application/pdf',
			'Content-Length' => (string) strlen($content),
			'Content-Disposition' => sprintf(
				'attachment; filename="%s-%s%s.pdf"',
				$this->fileName($person),
				$options->format->value,
				$pdf->fileSuffix(),
			),
		]);
	}

	/** The poster's choices for a file: without a chosen number of generations, the most that stay readable. */
	private function fileOptions(ServerRequestInterface $request, Person $person): PosterOptions
	{
		$query = $request->getQueryParams();
		$options = PosterOptions::fromQuery($query, $this->poster->availableDepth($person));

		return PosterOptions::hasDepth($query) ? $options : $options->withDepth($this->poster->readable($person, $options)->depth);
	}

	private function fileName(Person $person): string
	{
		return sprintf('plakat-%s', preg_replace('/[^a-z0-9-]/', '', $person->slug));
	}

	/** @param array<string, string> $args */
	private function person(array $args): Person
	{
		return $this->repository->person($args['slug']) ?? throw new NotFoundException();
	}
}

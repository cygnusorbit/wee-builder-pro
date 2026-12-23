<?php
/**
 * Headless browser client for the Clone Engine. The engine asks a browser service (Browserless, open source, Docker) to run
 * the capture and the measuring, so a clone needs no computer of the owner's: everything runs from WordPress over HTTP.
 *
 * @package WeeBuilderPro
 */

namespace WeeBuilderPro\CloneEngine;

defined( 'ABSPATH' ) || exit;

final class Browser {

	/** Capture: loads the page at each width, scrolls it, runs extract.js. */
	public const CAPTURE = <<<'JS'
export default async ({ page, context }) => {
	const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
	const out = { url: context.url, views: {} };
	for (const [name, w] of context.widths) {
		await page.setViewport({ width: w, height: 900 });
		await page.goto(context.url, { waitUntil: 'domcontentloaded', timeout: 45000 }); if (page.waitForNetworkIdle) { await page.waitForNetworkIdle({ idleTime: 500, concurrency: 2, timeout: 15000 }).catch(() => {}); } // 1116
		await page.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 600) { window.scrollTo(0, y); await new Promise((r) => setTimeout(r, 50)); } window.scrollTo(0, 0); });
		await sleep(context.settle);
		out.views[name] = await page.evaluate(context.extract);
	}
	return { data: out, type: 'application/json' };
};
JS;

	/** Measure: loads the draft page (signed in) at each width and lists every text, heading and button with its box. */
	public const MEASURE = <<<'JS'
export default async ({ page, context }) => {
	const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
	if (context.cookies && context.cookies.length) { await page.setCookie(...context.cookies); }
	if (context.rewrite && context.rewrite.from) {
		await page.setRequestInterception(true);
		page.on('request', (rq) => { const u = rq.url(); if (u.startsWith(context.rewrite.from)) { rq.continue({ url: context.rewrite.to + u.slice(context.rewrite.from.length) }); } else { rq.continue(); } });
	}
	const out = {};
	for (const [name, w] of context.widths) {
		await page.setViewport({ width: w, height: 900 });
		await page.goto(context.url, { waitUntil: 'domcontentloaded', timeout: 45000 }); if (page.waitForNetworkIdle) { await page.waitForNetworkIdle({ idleTime: 500, concurrency: 2, timeout: 15000 }).catch(() => {}); } // 1116
		await sleep(context.settle);
		out[name] = await page.evaluate(context.leaves);
		out[name + ':boxes'] = await page.evaluate(context.boxes);
	}
	return { data: out, type: 'application/json' };
};
JS;

	/** Page-side: every text, heading and button of the page content, in document order. */
	public const LEAVES = <<<'JS'
(() => { const out = []; document.querySelectorAll('.wee-text,.wee-heading,.wee-button').forEach((e) => { if (e.closest('header,footer,nav,#wpadminbar')) { return; } const r = e.getBoundingClientRect(); out.push({ i: out.length, s: e.textContent.replace(/\s+/g, ' ').trim().slice(0, 60), x: Math.round(r.left + scrollX), y: Math.round(r.top + scrollY), w: Math.round(r.width), h: Math.round(r.height) }); }); return out; })()
JS;

	/** Page-side: every container and column of the page content in document order, with its box, the number of lines its children make, wrap, direction and box sizing; and the page height. */
	public const BOXES = <<<'JS'
(() => { const lines = (e) => { const r = []; for (const c of e.children) { const b = c.getBoundingClientRect(); const p = getComputedStyle(c).position; if (b.width > 0 && b.height > 0 && p !== 'absolute' && p !== 'fixed') { r.push([b.top + scrollY, b.height]); } } r.sort((a, b) => a[0] - b[0]); let n = 0, bot = -1e9; for (const [y, h] of r) { if (y >= bot - 1) { n++; bot = y + h; } else if (y + h > bot) { bot = y + h; } } return n; }; const out = []; document.querySelectorAll('.wee-container,.wee-column').forEach((e) => { if (e.closest('header,footer,nav,#wpadminbar')) { return; } const b = e.getBoundingClientRect(); const cs = getComputedStyle(e); out.push({ i: out.length, t: e.classList.contains('wee-container') ? 'c' : 'k', x: Math.round(b.left + scrollX), y: Math.round(b.top + scrollY), w: Math.round(b.width), h: Math.round(b.height), l: lines(e), wr: cs.flexWrap, dr: cs.flexDirection, dp: cs.display, bs: cs.boxSizing, n: e.querySelectorAll('.wee-text,.wee-heading,.wee-button').length }); }); return { doc: Math.max(document.documentElement.scrollHeight, document.body.scrollHeight), boxes: out }; })()
JS;

	/** Visual: screenshots of the source and the draft at each width, compared in the browser (no image leaves it unless asked). */
	public const SHOT = <<<'JS'
export default async ({ page, context }) => {
	const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
	if (context.cookies && context.cookies.length) { await page.setCookie(...context.cookies); }
	const clean = () => { const vw = innerWidth, vh = innerHeight; document.querySelectorAll('body *').forEach((e) => { const cs = getComputedStyle(e); if (cs.position !== 'fixed') { return; } const r = e.getBoundingClientRect(); const z = parseInt(cs.zIndex, 10) || 0; const dlg = e.matches('dialog,[role=dialog],[aria-modal=true],[class*=modal],[class*=popup],[class*=overlay],[class*=backdrop],[id*=modal],[id*=popup]'); if (dlg || (z > 10 && r.width >= vw * 0.5 && r.height >= vh * 0.3)) { e.remove(); } }); document.documentElement.style.overflow = ''; document.body.style.overflow = ''; document.body.style.position = ''; };
	const compare = async (a, b, tw, band, want) => {
		const load = async (s) => { const bin = atob(s); const u8 = new Uint8Array(bin.length); for (let i = 0; i < bin.length; i++) { u8[i] = bin.charCodeAt(i); } try { return await createImageBitmap(new Blob([u8], { type: 'image/jpeg' })); } catch (e) { throw new Error('decode failed: ' + e + ' bytes ' + u8.length); } };
		const [A, B] = await Promise.all([load(a), load(b)]);
		const hA = Math.round(A.height * tw / A.width), hB = Math.round(B.height * tw / B.width), h = Math.min(hA, hB);
		const px = (I, hh) => { const c = document.createElement('canvas'); c.width = tw; c.height = hh; const x = c.getContext('2d'); x.drawImage(I, 0, 0, tw, hh); return { c, d: x.getImageData(0, 0, tw, h).data }; };
		const pa = px(A, hA), pb = px(B, hB);
		let total = 0, within = 0; const bands = [];
		for (let y0 = 0; y0 < h; y0 += band) {
			let bt = 0, bw = 0;
			for (let y = y0; y < Math.min(h, y0 + band); y++) { for (let x = 0; x < tw; x++) { const k = (y * tw + x) * 4; const d = Math.max(Math.abs(pa.d[k] - pb.d[k]), Math.abs(pa.d[k + 1] - pb.d[k + 1]), Math.abs(pa.d[k + 2] - pb.d[k + 2])); bt++; if (d <= 32) { bw++; } } }
			total += bt; within += bw; bands.push(Math.round(100 * bw / bt));
		}
		const r = { within: Math.round(1000 * within / total) / 10, heightSource: Math.round(A.height), heightClone: Math.round(B.height), bands };
		if (want) { r.imgSource = pa.c.toDataURL('image/jpeg', 0.6); r.imgClone = pb.c.toDataURL('image/jpeg', 0.6); }
		return r;
	};
	const out = {};
	for (const [name, w] of context.widths) {
		await page.setViewport({ width: w, height: 900 });
		const shots = [];
		const heights = [];
		for (const u of [context.src, context.draft]) {
			await page.goto(u, { waitUntil: 'domcontentloaded', timeout: 45000 }); if (page.waitForNetworkIdle) { await page.waitForNetworkIdle({ idleTime: 500, concurrency: 2, timeout: 15000 }).catch(() => {}); } // 1116
			await page.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 600) { window.scrollTo(0, y); await new Promise((r) => setTimeout(r, 40)); } window.scrollTo(0, 0); });
			await sleep(context.settle);
			await page.keyboard.press('Escape').catch(() => {});
			await page.evaluate(clean);
			await sleep(300);
			const hh = await page.evaluate('Math.max(document.documentElement.scrollHeight, document.body.scrollHeight)');
			heights.push(hh);
			const shot = await page.screenshot({ type: 'jpeg', quality: 60, encoding: 'base64', captureBeyondViewport: true, clip: { x: 0, y: 0, width: w, height: Math.min(hh, 12000) } });
			shots.push(typeof shot === 'string' ? shot : Buffer.from(shot).toString('base64'));
		}
		await page.goto('about:blank');
		out[name] = await page.evaluate(compare, shots[0], shots[1], 360, 40, !!context.images);
		out[name].pageHeights = heights;
	}
	return { data: out, type: 'application/json' };
};
JS;

	public static function ready(): bool {
		$s = Settings::get();

		return '' !== trim( (string) ( $s['browser_url'] ?? '' ) );
	}

	/**
	 * The page-side capture script (the same file the theme's recon driver uses).
	 */
	public static function extract_js(): string {
		$file = __DIR__ . '/js/extract.js';

		return is_readable( $file ) ? (string) file_get_contents( $file ) : '';
	}

	/**
	 * Run a Puppeteer function on the browser service and return what it returns.
	 *
	 * @param string              $code    ES module: export default async ({ page, context }) => ...
	 * @param array<string,mixed> $context Values handed to the function.
	 * @param int                 $timeout Seconds.
	 * @return array<string,mixed>|\WP_Error
	 */
	public static function run( string $code, array $context, int $timeout = 120 ): array|\WP_Error {
		$s    = Settings::get();
		$base = rtrim( trim( (string) ( $s['browser_url'] ?? '' ) ), '/' );

		if ( '' === $base ) {
			return new \WP_Error( 'wee_clone_browser_off', __( 'No browser service is set. Enter its address on the Clone Engine page (Capture tab).', 'wee-builder-pro' ), array( 'status' => 400 ) );
		}

		$token = trim( (string) ( $s['browser_token'] ?? '' ) );
		$url   = $base . '/function?timeout=' . ( $timeout * 1000 ) . ( '' !== $token ? '&token=' . rawurlencode( $token ) : '' );
		$res   = wp_remote_post(
			$url,
			array(
				'timeout' => $timeout,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( array( 'code' => $code, 'context' => $context ) ),
			)
		);

		if ( is_wp_error( $res ) ) {
			return new \WP_Error( 'wee_clone_browser_http', sprintf( /* translators: %s: error text */ __( 'The browser service did not answer: %s', 'wee-builder-pro' ), $res->get_error_message() ), array( 'status' => 502 ) );
		}

		$status = (int) wp_remote_retrieve_response_code( $res );
		$body   = (string) wp_remote_retrieve_body( $res );

		if ( $status < 200 || $status >= 300 ) {
			return new \WP_Error( 'wee_clone_browser_status', sprintf( /* translators: 1: HTTP status, 2: start of the reply */ __( 'The browser service answered %1$d: %2$s', 'wee-builder-pro' ), $status, substr( $body, 0, 300 ) ), array( 'status' => 502 ) );
		}

		$data = json_decode( $body, true );
		if ( is_array( $data ) && isset( $data['data'] ) && is_array( $data['data'] ) && isset( $data['type'] ) ) {
			$data = $data['data']; // some versions of the service return the wrapper as it was written.
		}

		return is_array( $data ) ? $data : new \WP_Error( 'wee_clone_browser_json', __( 'The browser service returned something that is not JSON.', 'wee-builder-pro' ), array( 'status' => 502 ) );
	}
}

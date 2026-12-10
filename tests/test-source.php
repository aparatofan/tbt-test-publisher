<?php
/** Standalone source parser regression fixtures (no WordPress required). */
define( 'ABSPATH', __DIR__ );
require __DIR__ . '/../includes/class-tbtpub-source.php';

$fixtures = array(
	array( 'tbt', '[tbt_test test="abc-123"]', true, 'abc-123' ),
	array( 'tbt', "[tbt_test test='abc']", true, 'abc' ),
	array( 'tbt', '[tbt_test test=abc]', true, 'abc' ),
	array( 'tbt', '[tbt_test]', false ),
	array( 'tbt', '[tbt_test test="abc" extra="yes"]', false ),
	array( 'tbt', '[tbt_test test=abc][qsm quiz=5]', false ),
	array( 'qsm', '[qsm quiz=232]', true ),
	array( 'qsm', '[mlw_quizmaster quiz="8"]', true ),
	array( 'qsm', '[qsm quiz=0]', false ),
	array( 'qsm', '[qsm quiz=abc]', false ),
	array( 'qsm', '<iframe>bad</iframe>', false ),
	array( 'multidecker', 'https://multidecker.com/deck/123', true ),
	array( 'multidecker', 'https://www.multidecker.com/deck/123?a=1', true ),
	array( 'multidecker', 'https://multidecker.com.evil.example/deck/123', false ),
	array( 'multidecker', 'https://multidecker.com@evil.example/deck/123', false ),
	array( 'multidecker', 'http://multidecker.com/deck/123', false ),
	array( 'other', 'javascript:alert(1)', false ),
	array( 'other', 'https://user:pass@example.com/quiz', false ),
	array( 'other', 'https://example.com/quiz', true ),
	array( 'other', '[activity id="123"]', true ),
	array( 'other', '[qsm quiz=5]', false ),
	array( 'other', '[activity][nested]', false ),
	array( 'other', '[activity]<script>alert(1)</script>', false ),
	array( 'other', "[activity id=\"<bad>\"]", false ),
	array( 'invalid', '[activity]', false ),
);
foreach ( $fixtures as $fixture ) {
	$result = TBTPUB_Source::parse( $fixture[0], $fixture[1] );
	if ( ( null !== $result ) !== $fixture[2] || ( isset( $fixture[3] ) && ( $result['slug'] ?? null ) !== $fixture[3] ) ) {
		fwrite( STDERR, 'Failed: ' . json_encode( $fixture ) . PHP_EOL );
		exit( 1 );
	}
}
echo count( $fixtures ) . " source validation fixtures passed.\n";

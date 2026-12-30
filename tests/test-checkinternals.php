<?php
/**
 * Test our plugin.
 *
 * @package AntiVirus
 */

/**
 * Class AntiVirus_Checkinternals_Test.
 *
 * Unit tests for the the {@link AntiVirus_CheckInternals} module.
 */
class AntiVirus_Checkinternals_Test extends AntiVirus_TestCase {

	/**
	 * Set up test.
	 *
	 * @inheritdoc
	 */
	public function setUp(): void {
		parent::setUp();

		require_once __DIR__ . '/../inc/class-antivirus-checkinternals.php';
	}

	/**
	 * Test theme file checks.
	 */
	public function test_theme_files(): void {
		$theme = new WP_Theme_Mock(
			'Theme 1',
			'theme1',
			array(
				'themefile1' => '/themes/theme1/themefile1',
				'themefile2' => '/themes/theme1/themefile2',
			)
		);

		$parent_theme = new WP_Theme_Mock(
			'Theme 2',
			'theme2',
			array(
				'themefile1' => '/themes/theme2/themefile1',
				'themefile3' => '/themes/theme2/themefile3',
			)
		);

		$checked_files = array();
		WP_Mock::userFunction( 'wp_get_theme' )
				->andReturn( $theme );
		WP_Mock::userFunction( 'validate_file' )
				->andReturnUsing(
					function ( $file ) use ( &$checked_files ) {
						$checked_files[] = $file;

						return 0;
					}
				);

		// Check standalone theme.
		self::assertFalse( AntiVirus_CheckInternals::_check_theme_files(), 'failed checking empty files' );
		self::assertEquals( 2, count( $checked_files ), 'unexpected number of checked files for standlone theme' );

		// Again with child theme.
		$theme->set( 'parent', $parent_theme );
		$checked_files = array();
		self::assertFalse( AntiVirus_CheckInternals::_check_theme_files(), 'failed checking empty files' );
		self::assertEquals( 4, count( $checked_files ), 'unexpected number of checked files for child theme' );
	}

	/**
	 * Ignore PHP comments without changing line numbers or dismissed warnings.
	 */
	public function test_theme_file_comments(): void {
		$file = '/themes/theme1/comments';
		WP_Mock::userFunction( 'validate_file' )->with( $file )->andReturn( 0 );

		$expected = array(
			2  => array( '$url = \'https://example.org\'; @span@file@/span@( $url );' ),
			8  => array( '@span@fread@/span@( $handle, 1 ); /* file()' ),
			10 => array( '*/ @span@fclose@/span@( $handle ); // readfile()' ),
			11 => array( '$text = "/* # // @span@file@/span@() */";' ),
			12 => array( '@span@readfile@/span@/* fopen() */( $path );' ),
			14 => array( '<@span@iframe@/span@ src="about:blank"></@span@iframe@/span@>' ),
		);
		self::assertSame( $expected, AntiVirus_CheckInternals::check_theme_file( $file ) );

		$this->update_options( array( 'white_list' => md5( 10 . $expected[10][0] ) ) );
		unset( $expected[10] );
		self::assertSame( $expected, AntiVirus_CheckInternals::check_theme_file( $file ) );
	}
}

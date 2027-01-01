<?php

declare(strict_types=1);

namespace OCA\Shopping_List\Tests\Unit;

use OCA\Shopping_List\Service\ScanText;
use PHPUnit\Framework\TestCase;

class ScanTextTest extends TestCase {
	public function testKeepsWhatIsOnTheListAsWritten(): void {
		self::assertSame(['4 Milk', '1 kg chicken necks', 'Käse', 'Mac & cheese'], ScanText::lines("4 Milk\n1 kg chicken necks\r\nKäse\n\nMac & cheese"));
	}

	public function testDropsBulletsNumberingAndMarkup(): void {
		self::assertSame(['Milk', 'Eggs', 'Bread', 'Lasagna', 'On the menu', 'Meals'], ScanText::lines("- Milk\n2. Eggs\n* **Bread**\n*Lasagna\n※On the menu\n? Meals"));
	}

	/** Only a number with a dot or bracket is numbering; any other is the amount. */
	public function testKeepsAmountsAtTheStart(): void {
		self::assertSame(['2 Milk', '1.5 l Juice'], ScanText::lines("2 Milk\n1.5 l Juice"));
	}

	public function testCircledAmountsAreNumbers(): void {
		self::assertSame(
			['4 Milk', '12 Eggs', '2 Bread', '3 Tea', '10 Limes', '5 Meals', '6 Pies', 'Rolls 7', '14 Buns'],
			ScanText::lines("④ Milk\n- ⑫Eggs\n❷ Bread\n➂ Tea\n➓ Limes\n5️⃣ Meals\n(6) Pies\nRolls ⑦\n⓮ Buns"),
		);
		self::assertSame(['Pies (6)', 'Milk (2 l)'], ScanText::lines("Pies (6)\nMilk (2 l)"));
	}

	public function testNumbersThatCountUpAreThoseOfTheRows(): void {
		self::assertSame(['Milk', '4 Eggs', 'Bread', '1.5 l Juice'], ScanText::lines("1 Milk\n2 4 Eggs\n3 Bread\n4 1.5 l Juice"));
		self::assertSame(['Milk', '4 Eggs', 'Bread', 'Tea'], ScanText::lines("1. Milk\n2. 4 Eggs\n3. Bread\n4. Tea"));
		self::assertSame(['Milk', 'Eggs', 'Bread', 'Tea'], ScanText::lines("① Milk\n② Eggs\n③ Bread\n④ Tea"));
		// The second column, with rows that are empty, crossed out or go on to the next line
		self::assertSame(['Milk', 'Rice', 'crackers', 'Tea', 'Limes'], ScanText::lines("11 Milk\n12 Rice\ncrackers\n13 ~~Eggs~~\n14\n15 Tea\n18 Limes"));
	}

	public function testAmountsThatDoNotCountUpAreKept(): void {
		self::assertSame(['1 Milk', '2 Eggs', '3 Bread'], ScanText::lines("1 Milk\n2 Eggs\n3 Bread"));
		self::assertSame(['1 Milk', '2 Eggs', '2 Bread', '3 Tea', '4 Limes'], ScanText::lines("1 Milk\n2 Eggs\n2 Bread\n3 Tea\n4 Limes"));
		self::assertSame(['1 Milk', '2 Eggs', '6 Bread', '12 Rolls'], ScanText::lines("1 Milk\n2 Eggs\n6 Bread\n12 Rolls"));
	}

	public function testDropsMarksAfterAnItem(): void {
		self::assertSame(['Mangoes', 'Pasta Salad 400g', 'Sugar-free cola'], ScanText::lines("Mangoes. -\nPasta Salad 400g.\nSugar-free cola"));
	}

	public function testDropsIntroductionsAndHeadings(): void {
		self::assertSame(['Milk'], ScanText::lines("Here is the list:\nDairy:\nMilk"));
	}

	public function testAnItemReadTwiceComesOnce(): void {
		self::assertSame(['Milk', 'Eggs'], ScanText::lines("Milk\nEggs\nmilk"));
	}

	public function testDropsWhatIsCrossedOut(): void {
		self::assertSame(['Milk', 'Eggs'], ScanText::lines("Milk\n~~Mint crunch~~\n- ~~Bread~~\n2. ~~Tea~~\n4 ~~Limes~~\nEggs"));
		self::assertSame(['Coles Spaghetti'], ScanText::lines('Coles ~~Coles~~ Spaghetti'));
		self::assertSame(['Milk', 'Eggs'], ScanText::lines("Milk\n~~Mint crunch\nbars~~\nEggs"));
	}

	public function testNoListIsNoLines(): void {
		self::assertSame([], ScanText::lines('NONE.'));
		self::assertSame([], ScanText::lines(''));
	}

	public function testAModelStuckInALoopIsCutOff(): void {
		self::assertCount(200, ScanText::lines(implode("\n", array_map(static fn (int $i): string => "Item $i", range(1, 500)))));
	}
}

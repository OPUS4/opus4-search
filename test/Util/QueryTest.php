<?php

/**
 * This file is part of OPUS. The software OPUS has been originally developed
 * at the University of Stuttgart with funding from the German Research Net,
 * the Federal Department of Higher Education and Research and the Ministry
 * of Science, Research and the Arts of the State of Baden-Wuerttemberg.
 *
 * OPUS 4 is a complete rewrite of the original OPUS software and was developed
 * by the Stuttgart University Library, the Library Service Center
 * Baden-Wuerttemberg, the Cooperative Library Network Berlin-Brandenburg,
 * the Saarland University and State Library, the Saxon State Library -
 * Dresden State and University Library, the Bielefeld University Library and
 * the University Library of Hamburg University of Technology with funding from
 * the German Research Foundation and the European Regional Development Fund.
 *
 * LICENCE
 * OPUS is free software; you can redistribute it and/or modify it under the
 * terms of the GNU General Public License as published by the Free Software
 * Foundation; either version 2 of the Licence, or any later version.
 * OPUS is distributed in the hope that it will be useful, but WITHOUT ANY
 * WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
 * FOR A PARTICULAR PURPOSE. See the GNU General Public License for more
 * details. You should have received a copy of the GNU General Public License
 * along with OPUS; if not, write to the Free Software Foundation, Inc., 51
 * Franklin Street, Fifth Floor, Boston, MA 02110-1301, USA.
 *
 * @copyright   Copyright (c) 2008, OPUS 4 development team
 * @license     http://www.gnu.org/licenses/gpl.html General Public License
 */

namespace OpusTest\Search\Util;

use Opus\Search\SearchException;
use Opus\Search\Util\Query;
use OpusTest\Search\TestAsset\TestCase;

class QueryTest extends TestCase
{
    public function testEscape()
    {
        $query = new Query();

        $this->assertEquals('test', $query->escape('test'));
        $this->assertEquals('test\[\]', $query->escape('test[]'));

        $this->assertEquals('Joh"n"', $query->escape('Joh"n')); // TODO why? Does it make sense?
        $this->assertEquals('J"oh"n', $query->escape('J"oh"n'));

        $this->assertEquals('Plus\+Test', $query->escape('Plus+Test'));

        $this->assertEquals('\(1\+1\)\:2', $query->escape('(1+1):2'));
    }

    public function testEscapeIgnore()
    {
        $query = new Query();

        $this->assertEquals('test*', $query->escape('test*'));
        $this->assertEquals('test?', $query->escape('test?'));
    }

    public function testEscapeEscapes()
    {
        $query = new Query();

        $this->assertEquals('Plus\\\\\\+Test', $query->escape('Plus\+Test')); // TODO does it make sense?

        $this->assertEquals('Double\\\\\\+Escape\\\\\\+Test', $query->escape('Double\+Escape\+Test'));
    }

    public function testEscapeNotWithinQuotes()
    {
        $query = new Query();

        $this->assertEquals('"te+st"\+', $query->escape('"te+st"+'));
    }

    public function testEscapeAddQuoteAtEndIfUnevenQuotesIncludingEscapedQuotes()
    {
        $query = new Query();

        $this->assertEquals('j\\\\"ohn+D\"oe"', $query->escape('j\"ohn+D\"oe'));
        $this->assertEquals('D\\\\"oe, J\"ane"', $query->escape('D\"oe, J\"ane'));
    }

    public function testEscapeUnevenQuotes()
    {
        $query = new Query();

        $this->assertEquals('"test"', $query->escape('"test'));
        $this->assertEquals('test""', $query->escape('test"'));
        $this->assertEquals('"test"', $query->escape('"test"'));
        $this->assertEquals('"te"st""', $query->escape('"te"st"'));
        $this->assertEquals('"te\"st"""', $query->escape('"te\"st"'));
        $this->assertEquals('te\\\\"st"', $query->escape('te\"st')); // TODO this probably does not make sense
    }

    public function testLowercaseWildcardQuery()
    {
        $query = new Query();

        $this->assertEquals('TeSt', $query->lowercaseWildcardQuery('TeSt'));
        $this->assertEquals('te?t', $query->lowercaseWildcardQuery('TE?t'));
        $this->assertEquals('test*', $query->lowercaseWildcardQuery('TeSt*'));
    }

    public function testAddFilterQueryHasFulltextAcceptsBooleanValues()
    {
        $values = [
            'true'     => 'has_fulltext:true',
            'false'    => 'has_fulltext:false',
            'TRUE'     => 'has_fulltext:TRUE',
            'False'    => 'has_fulltext:False',
            " true \n" => 'has_fulltext:true',
        ];

        foreach ($values as $value => $expected) {
            $query = new Query();
            $query->addFilterQuery('has_fulltext', $value);

            $this->assertSame([$expected], $query->getFilterQueries());
        }
    }

    public function testAddFilterQueryHasFulltextRejectsInvalidValues()
    {
        $values = [
            '',
            '*',
            '1',
            'yes',
            'true OR *:*',
            'true OR server_state:unpublished',
            "false\nOR server_state:unpublished",
            'true _query_:"{!lucene}*:*"',
        ];

        foreach ($values as $value) {
            $query     = new Query();
            $exception = null;

            try {
                $query->addFilterQuery('has_fulltext', $value);
            } catch (SearchException $e) {
                $exception = $e;
            }

            $this->assertNotNull($exception, "Value '$value' should have been rejected.");
            $this->assertSame([], $query->getFilterQueries(), "Value '$value' must not be added as filter query.");
        }
    }

    public function testAddFilterQueryUsesRawQueryParserForOtherFields()
    {
        $query = new Query();
        $query->addFilterQuery('server_state', 'published OR *:*');

        $this->assertSame(['{!raw f=server_state}published OR *:*'], $query->getFilterQueries());
    }
}

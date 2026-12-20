<?php

declare(strict_types=1);

namespace Clesson\Silverstripe\Forms\GridField;

use SilverStripe\Control\NullHTTPRequest;
use SilverStripe\Forms\GridField\GridField;
use SilverStripe\Forms\GridField\GridFieldLazyLoader;
use SilverStripe\Model\List\SS_List;

/**
 * Loads the rows of a GridField only when its tab is opened.
 *
 * The core component empties the list for every request that does not reload the GridField itself. Opening a
 * record or downloading an export therefore works on an empty list, which disables the previous and next
 * buttons of the record. This component only empties the list while the surrounding form is rendered.
 *
 * @package Clesson\GridfieldPro
 * @subpackage Forms
 */
class GridFieldTabLoader extends GridFieldLazyLoader
{
    /** Keeps the list as soon as a request addresses the GridField itself, e.g. one of its records. */
    public function getManipulatedData(GridField $gridField, SS_List $dataList): SS_List
    {
        if (!$gridField->getRequest() instanceof NullHTTPRequest) {
            return $dataList;
        }
        return parent::getManipulatedData($gridField, $dataList);
    }
}

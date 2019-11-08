<?php
namespace Codexonics\PrimeMoverFramework\streams;

/*
 * This file is part of the Codexonics.PrimeMoverFramework package.
 *
 * (c) Codexonics Ltd
 *
 * This package is Open Source Software. For the full copyright and license
 * information, please view the LICENSE file which was distributed with this
 * source code.
 */

use SplHeap;
use SplFixedArray;
use Codexonics\PrimeMoverFramework\classes\PrimeMoverSystemAuthorization;
use Codexonics\PrimeMoverFramework\classes\PrimeMoverSystemFunctions;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Prime Mover Iterator primarily used
 * For sorting files during export as its added to the archive
 */
class PrimeMoverIterators extends SplHeap
{
    private $system_functions;
    private $system_authorization;
    
    /**
     * Constructor
     * @param PrimeMoverSystemAuthorization $system_authorization
     * @param PrimeMoverSystemFunctions $system_functions
     */
    public function __construct(PrimeMoverSystemAuthorization $system_authorization, PrimeMoverSystemFunctions $system_functions) {
        $this->system_functions = $system_functions;
        $this->system_authorization = $system_authorization;
    }

    /**
     * Get system functions
     * @return \Codexonics\PrimeMoverFramework\classes\PrimeMoverSystemFunctions
     */
    public function getSystemFunctions()
    {
        return $this->system_functions;
    }
    
    /**
     * Get system authorization
     * @return \Codexonics\PrimeMoverFramework\classes\PrimeMoverSystemAuthorization
     */
    public function getSystemAuthorization()
    {
        return $this->system_authorization;
    }
    
     /**
     * Insert items to heap
     * @param SplFixedArray $iterator
     */
    public function insertItems(SplFixedArray $iterator) {
        if ( ! $this->getSystemAuthorization()->isUserAuthorized()) {
            return;
        }
        foreach ($iterator as $item) {
            $this->insert($item);
        }
    }    
    
    /**
     * Compare
     * {@inheritDoc}
     * @see SplHeap::compare()
     */
    public function compare($a, $b)
    {
        clearstatcache();        
        
        if ($this->getSystemFunctions()->fileSize64($a) === $this->getSystemFunctions()->fileSize64($b)) {
            return 0;
        }
        
        if ($this->getSystemFunctions()->fileSize64($a) > $this->getSystemFunctions()->fileSize64($b)) {
            return -1;;
            
        } else {
            return 1;
        }
    }
}
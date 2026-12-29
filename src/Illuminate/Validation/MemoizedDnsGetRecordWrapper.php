<?php

namespace Illuminate\Validation;

use Egulias\EmailValidator\Validation\DNSGetRecordWrapper;
use Egulias\EmailValidator\Validation\DNSRecords;

class MemoizedDnsGetRecordWrapper extends DNSGetRecordWrapper
{
    /**
     * The DNS records that have already been retrieved, keyed by host and type.
     *
     * @var array<string, array<int, \Egulias\EmailValidator\Validation\DNSRecords>>
     */
    protected $records = [];

    /**
     * Create a new memoized DNS record wrapper instance.
     *
     * @param  \Egulias\EmailValidator\Validation\DNSGetRecordWrapper  $dns
     */
    public function __construct(protected DNSGetRecordWrapper $dns)
    {
    }

    /**
     * Get the DNS records for the given host, only looking up each host and type once.
     */
    public function getRecords(string $host, int $type): DNSRecords
    {
        return $this->records[$host][$type] ??= $this->dns->getRecords($host, $type);
    }
}

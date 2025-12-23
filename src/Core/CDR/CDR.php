<?php

namespace Jezebel\Core\CDR;

class CDR
{
    public function __construct(
        public int $id,
        public string $calldate,
        public string $clid,
        public string $src,
        public string $dst,
        public string $dcontext,
        public string $channel,
        public string $dstchannel,
        public string $lastapp,
        public string $lastdata,
        public int $duration,
        public int $billsec,
        public string $disposition,
        public int $amaflags,
        public string $accountcode,
        public string $uniqueid,
        public string $userfield
    ) {
    }
}

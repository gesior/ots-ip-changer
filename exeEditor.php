<?php

class ExeEditor
{
    private $rsa;
    private $newHost;

    public function __construct()
    {
        $this->rsa = '109120132967399429278860960508995541528237502902798129123468757937266291492576446330739696001110603907230888610072655818825358503429057592827629436413108566029093628212635953836686562675849720620786279431090218017681061521755056710823876476444260558147179707119674283982419152118103759076030616683978566631413';
        $this->newHost = '127.0.0.1';
    }

    function process($inputFilePath, $outfitFilePath)
    {
        if (strlen($this->rsa) !== 309) {
            throw new RuntimeException('RSA must be 309 digits long.');
        }
        if (strlen($this->newHost) > 17) {
            throw new RuntimeException('IP/Domain length must not exceed 17 characters');
        }

        $file = file_get_contents($inputFilePath);
        $progressText = '';

        // Replace RSA Keys
        if (preg_match('/[0-9]{309}/', $file, $matches)) {
            $oldRsa = $matches[0];
            $file = str_replace($oldRsa, $this->rsa, $file);
            $progressText .= '<div class="action">RSA KEY REPLACED</div>';
            $progressText .= '<div class="old_value">Old RSA (309 digits) found and replaced.</div>';
        }

        // List of domains to replace
        $domainsToReplace = [];

        $domainsToReplace[] = "tibia1.cipsoft.com";
        $domainsToReplace[] = "tibia2.cipsoft.com";
        $domainsToReplace[] = "server.tibia.com";
        $domainsToReplace[] = "server2.tibia.com";

        for ($i = 1; $i <= 5; $i++) {
            $domainsToReplace[] = "login0" . $i . ".tibia.com";
            $domainsToReplace[] = "tibia0" . $i . ".cipsoft.com";
        }

        foreach ($domainsToReplace as $oldDomain) {
            $pos = strpos($file, $oldDomain);
            while ($pos !== false) {
                $oldLen = strlen($oldDomain);
                $newLen = strlen($this->newHost);
                $paddingLen = $oldLen - $newLen;

                if ($paddingLen < 0) {
                    // This shouldn't happen based on the 17 char limit, but safety first
                    throw new RuntimeException(
                        "Target domain '$oldDomain' is shorter than new host. Cannot replace without changing file size."
                    );
                }

                $replacement = $this->newHost . str_repeat("\x00", $paddingLen);
                $file = substr_replace($file, $replacement, $pos, $oldLen);

                $progressText .= '<div class="action">Domain replaced</div>';
                $progressText .= '<div class="old_value">Replaced: ' . $oldDomain . '</div>';
                $progressText .= '<div class="new_value">With: ' . $this->newHost . ' (padded with ' . $paddingLen . ' NULLs)</div>';

                // Look for next occurrence
                $pos = strpos($file, $oldDomain, $pos + $oldLen);
            }
        }

        $zip = new ZipArchive;
        $res = $zip->open($outfitFilePath, ZipArchive::CREATE);
        if ($res === true) {
            $zip->addFromString('Tibia.exe', $file);
            $zip->close();
        } else {
            throw new RuntimeException('Failed to save in ZIP.');
        }
        return $progressText;
    }

    public function getRsa()
    {
        return $this->rsa;
    }

    public function setRsa($rsa)
    {
        $this->rsa = $rsa;
    }

    public function getNewHost()
    {
        return $this->newHost;
    }

    public function setNewHost($host)
    {
        $this->newHost = $host;
    }
}

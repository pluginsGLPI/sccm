<?php

/**
 * -------------------------------------------------------------------------
 * SCCM plugin for GLPI
 * -------------------------------------------------------------------------
 *
 * LICENSE
 *
 * This file is part of SCCM.
 *
 * SCCM is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * SCCM is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with SCCM. If not, see <http://www.gnu.org/licenses/>.
 * -------------------------------------------------------------------------
 * @author    François Legastelois
 * @copyright Copyright (C) 2014-2023 by SCCM plugin team.
 * @license   GPLv3 https://www.gnu.org/licenses/gpl-3.0.html
 * @link      https://github.com/pluginsGLPI/sccm
 * -------------------------------------------------------------------------
 */

declare(strict_types=1);

/**
 * -------------------------------------------------------------------------
 * SCCM plugin for GLPI
 * -------------------------------------------------------------------------
 *
 * LICENSE
 *
 * This file is part of SCCM.
 *
 * SCCM is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * SCCM is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with SCCM. If not, see <http://www.gnu.org/licenses/>.
 * -------------------------------------------------------------------------
 * @author    François Legastelois
 * @copyright Copyright (C) 2014-2023 by SCCM plugin team.
 * @license   GPLv3 https://www.gnu.org/licenses/gpl-3.0.html
 * @link      https://github.com/pluginsGLPI/sccm
 * -------------------------------------------------------------------------
 */

use Glpi\Plugin\Hooks;

/** @phpstan-ignore theCodingMachineSafe.function (safe to assume this isn't already defined) */
define('PLUGIN_SCCM_VERSION', '2.7.1');
/** @phpstan-ignore theCodingMachineSafe.function (safe to assume this isn't already defined) */
define("PLUGIN_SCCM_MIN_GLPI", "12.0.0");
/** @phpstan-ignore theCodingMachineSafe.function (safe to assume this isn't already defined) */
define("PLUGIN_SCCM_MAX_GLPI", "12.0.99");

function plugin_init_sccm()
{
    /** @var array $PLUGIN_HOOKS */
    global $PLUGIN_HOOKS;

<<<<<<< HEAD
    $plugin = new Plugin();

    if ($plugin->isActivated("sccm") && Session::getLoginUserID() && Session::haveRight(Config::$rightname, UPDATE)) {
=======
    if (Session::getLoginUserID() && Session::haveRight("config", UPDATE)) {
>>>>>>> 1aafaab ([Perf] Reduce SQL queries per request and add timeouts to SCCM connections (#208))
        $PLUGIN_HOOKS[Hooks::CONFIG_PAGE]['sccm'] = "front/config.php";
        $PLUGIN_HOOKS[Hooks::MENU_TOADD]['sccm'] = ['config' => PluginSccmMenu::class];
    }

    // Encryption
    $PLUGIN_HOOKS[Hooks::SECURED_FIELDS]['sccm'] = [
        'glpi_plugin_sccm_configs.sccmdb_password',
        'glpi_plugin_sccm_configs.auth_info',
    ];
}

/**
 * function to define the version for glpi for plugin
 *
 * @return array
 */
function plugin_version_sccm()
{
    return [
        'name' => __s("SCCM", "sccm"),
        'version' => PLUGIN_SCCM_VERSION,
        'author'  => "TECLIB'",
        'license' => 'GPLv3',
        'homepage' => 'https://github.com/pluginsGLPI/sccm',
        'csp_compliant' => true,
        'requirements'   => [
            'glpi'   => [
                'min' => PLUGIN_SCCM_MIN_GLPI,
                'max' => PLUGIN_SCCM_MAX_GLPI,
            ],
            'php'    => [
                'exts' => [
                    'sqlsrv'    => [
                        'required'  => true,
                        'function'  => 'sqlsrv_connect',
                    ],
                    'curl'      => [
                        'required'  => true,
                        'function'  => 'curl_init',
                    ],
                ],
            ],
        ],
    ];
}

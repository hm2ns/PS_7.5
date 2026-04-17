<?php
$routerMap = [];

class Router {
    static public function getUri($o = 0) {
        $uri = $_SERVER['REQUEST_URI'];
        if ($uri === '/' || $uri[1] === '?') return '/';
        $uri = addslashes($uri);
        $qp = stripos($uri, "?") - 1;
        if ($qp <= 0) $qp = strlen($uri) - 1;
        $uri = substr($uri, 1, $qp);
        $uri = str_replace("//", "/", $uri);
        $uri = str_replace("\\", "/", $uri);
        $uri = trim($uri);
        $uri = str_replace("..", "", $uri);
        $uri = str_replace([".aspx", ".php", ".html", ".md", ".htm", ".js", ".css"], "", $uri);
        return $o ? $_SERVER['REQUEST_URI'] : $uri;
    }

    // 辅助方法：将路径模式如 "index/<pagecnt>/pages" 转为正则，并返回参数名列表
    static private function buildRegexPattern($pattern, &$paramNames) {
        // 转义非参数部分的特殊正则字符
        $pattern = preg_quote($pattern, '/');
        // 将 <param> 替换为捕获组 (.*?) 并记录参数名
        $pattern = preg_replace_callback('/\\\\<([a-zA-Z_][a-zA-Z0-9_]*)\\\\>/', function($matches) use (&$paramNames) {
            $paramNames[] = $matches[1];
            return '([^\/]+)'; // 匹配非/字符，避免跨段
        }, $pattern);

        return '/^' . $pattern . '$/';
    }

    // 注册路由的通用方法（支持参数）
    static private function registerRoute($method, $uri, $scp) {
        global $routerMap;
        $paramNames = [];
        $regex = self::buildRegexPattern($uri, $paramNames);
        $routerMap[$method][] = [
            'pattern' => $uri,
            'regex' => $regex,
            'param_names' => $paramNames,
            'script' => $scp
        ];
    }

    static public function login($uri, $scp) {
        self::registerRoute('login', $uri, $scp);
    }

    static public function any($uri, $scp) {
        self::registerRoute('any', $uri, $scp);
    }

    static public function guest($uri, $scp) {
        self::registerRoute('guest', $uri, $scp);
    }

    static public function admin($uri, $scp) {
        self::registerRoute('admin', $uri, $scp);
    }

    static public function post($uri, $scp) {
        self::registerRoute('post', $uri, $scp);
    }

    static public function loadRouteMap() {
        global $routerMap;
        include includeC("route");
        return;
    }

    static public function GetScriptPath($ru, $userpower = 0) {
        global $glopath;
        global $routerMap;

        if (empty($routerMap)) Router::loadRouteMap();

        // 初始化 PATH_VAR
        $GLOBALS['PATH_VAR'] = [];

        // 检查顺序：any > 权限相关 > 404
        $methodsToCheck = ['any'];

        if ($userpower >= 3) {
            $methodsToCheck[] = 'admin';
        }
        if ($userpower >= 1) {
            $methodsToCheck[] = 'login';
        }
        if ($userpower == 0) {
            $methodsToCheck[] = 'guest';
        }

        foreach ($methodsToCheck as $method) {
            if (isset($routerMap[$method]) && is_array($routerMap[$method])) {
                foreach ($routerMap[$method] as $route) {
                    if (preg_match($route['regex'], $ru, $matches)) {
                        // 提取参数
                        $params = [];
                        for ($i = 0; $i < count($route['param_names']); $i++) {
                            $params[$route['param_names'][$i]] = $matches[$i + 1]; // $matches[0] 是完整匹配
                        }
                        $GLOBALS['PATH_VAR'] = $params;
                        return $route['script'];
                    }
                }
            }
        }

        // 权限不足时重定向到登录
        if (isset($routerMap['login']) && is_array($routerMap['login']) && $userpower == 0) {
            foreach ($routerMap['login'] as $route) {
                if (preg_match($route['regex'], $ru, $matches)) {
                    return $glopath . "user/login";
                }
            }
        }

        return "error/404";
    }

    static public function pathParam(string $id="") {
        if($id)
            return $GLOBALS['PATH_VAR'][$id]??null;
        return $GLOBALS['PATH_VAR'];
    }
}
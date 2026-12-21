#pragma once

#include <chrono>
#include <map>
#include <string>
#include <string_view>

namespace embernet::http {

using Headers = std::map<std::string, std::string>;

struct HttpResponse {
    long statusCode{0};
    std::string body;
    Headers headers;
    std::string error;

    [[nodiscard]] bool transportSucceeded() const noexcept;
    [[nodiscard]] bool isSuccessful() const noexcept;
};

class HttpClient final {
public:
    explicit HttpClient(
        std::string baseUrl,
        Headers defaultHeaders = {},
        std::chrono::milliseconds timeout = std::chrono::seconds{5},
        std::chrono::milliseconds connectTimeout = std::chrono::seconds{2}
    );

    [[nodiscard]] HttpResponse get(
        std::string_view path,
        const Headers& headers = {}
    ) const;

    [[nodiscard]] HttpResponse post(
        std::string_view path,
        std::string body,
        const Headers& headers = {}
    ) const;

private:
    [[nodiscard]] std::string makeUrl(std::string_view path) const;
    [[nodiscard]] Headers mergeHeaders(const Headers& headers) const;

    std::string baseUrl_;
    Headers defaultHeaders_;
    std::chrono::milliseconds timeout_;
    std::chrono::milliseconds connectTimeout_;
};

} // namespace embernet::http


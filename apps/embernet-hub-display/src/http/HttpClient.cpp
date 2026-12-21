#include "http/HttpClient.hpp"

#include <cpr/cpr.h>

#include <utility>

namespace {

cpr::Header toCprHeaders(const embernet::http::Headers& headers)
{
    cpr::Header result;
    for (const auto& [name, value] : headers) {
        result.insert_or_assign(name, value);
    }

    return result;
}

embernet::http::HttpResponse toHttpResponse(cpr::Response response)
{
    embernet::http::Headers headers;
    for (const auto& [name, value] : response.header) {
        headers.insert_or_assign(name, value);
    }

    return {
        .statusCode = response.status_code,
        .body = std::move(response.text),
        .headers = std::move(headers),
        .error = std::move(response.error.message),
    };
}

} // namespace

namespace embernet::http {

bool HttpResponse::transportSucceeded() const noexcept
{
    return error.empty();
}

bool HttpResponse::isSuccessful() const noexcept
{
    return transportSucceeded() && statusCode >= 200 && statusCode < 300;
}

HttpClient::HttpClient(
    std::string baseUrl,
    Headers defaultHeaders,
    const std::chrono::milliseconds timeout,
    const std::chrono::milliseconds connectTimeout
)
    : baseUrl_{std::move(baseUrl)}
    , defaultHeaders_{std::move(defaultHeaders)}
    , timeout_{timeout}
    , connectTimeout_{connectTimeout}
{
    while (baseUrl_.size() > 1 && baseUrl_.back() == '/') {
        baseUrl_.pop_back();
    }
}

HttpResponse HttpClient::get(
    const std::string_view path,
    const Headers& headers
) const
{
    auto response = cpr::Get(
        cpr::Url{makeUrl(path)},
        toCprHeaders(mergeHeaders(headers)),
        cpr::Timeout{timeout_},
        cpr::ConnectTimeout{connectTimeout_}
    );

    return toHttpResponse(std::move(response));
}

HttpResponse HttpClient::post(
    const std::string_view path,
    std::string body,
    const Headers& headers
) const
{
    auto response = cpr::Post(
        cpr::Url{makeUrl(path)},
        toCprHeaders(mergeHeaders(headers)),
        cpr::Body{std::move(body)},
        cpr::Timeout{timeout_},
        cpr::ConnectTimeout{connectTimeout_}
    );

    return toHttpResponse(std::move(response));
}

std::string HttpClient::makeUrl(const std::string_view path) const
{
    if (path.empty()) {
        return baseUrl_;
    }

    if (path.starts_with("http://") || path.starts_with("https://")) {
        return std::string{path};
    }

    if (path.front() == '/') {
        return baseUrl_ + std::string{path};
    }

    return baseUrl_ + '/' + std::string{path};
}

Headers HttpClient::mergeHeaders(const Headers& headers) const
{
    auto merged = defaultHeaders_;
    for (const auto& [name, value] : headers) {
        merged.insert_or_assign(name, value);
    }

    return merged;
}

} // namespace embernet::http


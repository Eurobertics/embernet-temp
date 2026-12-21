#pragma once

#include "application/DashboardSnapshot.hpp"
#include "http/HttpClient.hpp"

#include <string>

namespace embernet::application {

class EmberNetApi final {
public:
    EmberNetApi(std::string baseUrl, std::string apiToken, std::string sensorIdentifier);

    [[nodiscard]] DashboardSnapshot fetchDashboard() const;

private:
    http::HttpClient client_;
    std::string sensorIdentifier_;
};

} // namespace embernet::application

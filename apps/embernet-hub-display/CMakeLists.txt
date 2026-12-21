cmake_minimum_required(VERSION 3.25)

project(
    embernet-hub-display
    VERSION 0.1.0
    DESCRIPTION "Direct-display UI for the EmberNet hub"
    LANGUAGES C CXX
)

set(CMAKE_C_STANDARD 11)
set(CMAKE_C_STANDARD_REQUIRED ON)
set(CMAKE_CXX_STANDARD 20)
set(CMAKE_CXX_STANDARD_REQUIRED ON)
set(CMAKE_CXX_EXTENSIONS OFF)

include(FetchContent)

find_package(Threads REQUIRED)

set(
    EMBERNET_PLATFORM_BACKEND
    "SDL"
    CACHE STRING
    "Platform backend: SDL or LINUX"
)
set_property(CACHE EMBERNET_PLATFORM_BACKEND PROPERTY STRINGS SDL LINUX)

if(EMBERNET_PLATFORM_BACKEND STREQUAL "SDL")
    find_package(SDL2 REQUIRED CONFIG)
elseif(NOT EMBERNET_PLATFORM_BACKEND STREQUAL "LINUX")
    message(FATAL_ERROR "EMBERNET_PLATFORM_BACKEND must be SDL or LINUX")
endif()

set(CPR_USE_SYSTEM_CURL ON CACHE BOOL "" FORCE)
set(CPR_BUILD_TESTS OFF CACHE BOOL "" FORCE)
set(CPR_BUILD_TESTS_SSL OFF CACHE BOOL "" FORCE)

FetchContent_Declare(
    cpr
    GIT_REPOSITORY https://github.com/libcpr/cpr.git
    GIT_TAG 1.14.2
    GIT_SHALLOW TRUE
)
FetchContent_MakeAvailable(cpr)

FetchContent_Declare(
    json
    GIT_REPOSITORY https://github.com/nlohmann/json.git
    GIT_TAG v3.12.0
    GIT_SHALLOW TRUE
)
FetchContent_MakeAvailable(json)

set(LV_BUILD_CONF_PATH "${CMAKE_CURRENT_SOURCE_DIR}/config/lv_conf.h" CACHE STRING "" FORCE)
set(CONFIG_LV_BUILD_EXAMPLES OFF CACHE BOOL "" FORCE)
set(CONFIG_LV_BUILD_DEMOS OFF CACHE BOOL "" FORCE)
set(CONFIG_LV_USE_THORVG_INTERNAL OFF CACHE BOOL "" FORCE)

FetchContent_Declare(
    lvgl
    GIT_REPOSITORY https://github.com/lvgl/lvgl.git
    GIT_TAG v9.5.0
    GIT_SHALLOW TRUE
)
FetchContent_MakeAvailable(lvgl)

if(EMBERNET_PLATFORM_BACKEND STREQUAL "LINUX")
    target_compile_definitions(lvgl PUBLIC EMBERNET_LINUX_BACKEND=1)
endif()

add_executable(
    embernet-hub-display
    src/main.cpp
    src/application/AppConfig.cpp
    src/application/DataWorker.cpp
    src/application/EmberNetApi.cpp
    src/http/HttpClient.cpp
    src/ui/Dashboard.cpp
)

if(EMBERNET_PLATFORM_BACKEND STREQUAL "SDL")
    target_sources(embernet-hub-display PRIVATE src/platform/SdlBackend.cpp)
else()
    target_sources(embernet-hub-display PRIVATE src/platform/LinuxBackend.cpp)
endif()

target_include_directories(
    embernet-hub-display
    PRIVATE
        "${CMAKE_CURRENT_SOURCE_DIR}/src"
)

target_link_libraries(
    embernet-hub-display
    PRIVATE
        cpr::cpr
        lvgl
        nlohmann_json::nlohmann_json
        Threads::Threads
)

if(EMBERNET_PLATFORM_BACKEND STREQUAL "SDL")
    target_link_libraries(embernet-hub-display PRIVATE SDL2::SDL2)
endif()

target_compile_options(
    embernet-hub-display
    PRIVATE
        $<$<CXX_COMPILER_ID:GNU,Clang>:-Wall;-Wextra;-Wpedantic>
)

install(TARGETS embernet-hub-display RUNTIME DESTINATION bin)

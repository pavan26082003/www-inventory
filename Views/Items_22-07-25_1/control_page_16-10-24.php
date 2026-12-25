<?php 
/*$jsonResponse = '{
    "url": "action=auto_get_nodes_params",
    "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJwaG9uZV92ZXJpZmllZCI6dHJ1ZSwiY3VzdG9tOnVzZXJfaWQiOiIzMTAiLCJ0b2tlbl91c2UiOiJpZCIsImF1dGhfdGltZSI6MTY2NzAyMjI0MiwiZXhwIjoxNjY3MDI1ODQyLCJpYXQiOjE2NjcwMjIyNDIsInBob25lIjoiNzg5MzMyNTM1MCJ9.hyWXbJ-WP3XwFTslQQaxVzqzHINvC0zREZNpXt6lQF0",
    "node_id": "FFFFFFFFFFFFFFFF8200000000004200",
    "device_id": "FFFFFFFFFFFFFFFF8200000000004200",
    "payload": "DEE7010101050100FF000000963FF600003EAE000041BF0000453300000A",
    "fan_7E000042": {
        "Page1": {
            "power": true,
            "Speed": 4,
            "direction": "1",
            "Led": false,
            "rpm": 150,
            "Current": 0.33984375,
            "Voltage": "23.875",
            "name": "fan",
            "Led Color": 2
        }
    }
}';*/
/*
   $response= '{
    "node_details": [
        {
            "id": "FFFFFFFFFFFFFFFF7EC2000000004200",
            "config": {
                "attributes": [
                    {
                        "name": "serial_num",
                        "value": "1345"
                    },
                    {
                        "name": "model",
                        "value": "wifi"
                    }
                ],
                "config_version": "2020-03-20",
                "devices": [
                    {
                        "name": null,
                        "total_pages": "3",
                        "attributes": [
                            {
                                "name": "Device Id",
                                "value": "FFFFFFFFFFFFFFFF7EC2000000004200"
                            },
                            {
                                "name": "mac",
                                "value": "CC:50:E3:16:1D:6F"
                            }
                        ],
                        "pages": {
                            "Page0": [
                                {
                                    "frame": {
                                        "name": "BAUDRATE",
                                        "multiple_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "trigger_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "commands": [
                                            {
                                                "default_name": "CommandId",
                                                "value": "BC",
                                                "Field_description": "CommandId",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 1,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "baudrate",
                                                "asperui_value": 0,
                                                "value": "00",
                                                "Field_description": "Data",
                                                "type": "Fixed Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 2,
                                                "ui_type": "Drop Down",
                                                "ui_ids": 1,
                                                "asperui": [
                                                    "4800",
                                                    "9600",
                                                    "57600",
                                                    "38400",
                                                    "115200",
                                                    "230400"
                                                ],
                                                "asperui_values": [
                                                    "30",
                                                    "31",
                                                    "32",
                                                    "33",
                                                    "34",
                                                    "35"
                                                ],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 0,
                                                    "max": 0
                                                }
                                            },
                                            {
                                                "default_name": "Terminator",
                                                "value": "0A",
                                                "Field_description": "Terminator",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 3,
                                                "ui_type": "None"
                                            }
                                        ],
                                        "response": [],
                                        "error": []
                                    }
                                },
                                {
                                    "frame": {
                                        "name": "Uart msg ID",
                                        "multiple_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "trigger_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "commands": [
                                            {
                                                "default_name": "CommandId",
                                                "value": "D6",
                                                "Field_description": "CommandId",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 1,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "uartmsgid",
                                                "asperui_value": 0,
                                                "value": "00",
                                                "Field_description": "Data",
                                                "type": "Fixed Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 2,
                                                "ui_type": "Drop Down",
                                                "ui_ids": 2,
                                                "asperui": [
                                                    "disable",
                                                    "enable"
                                                ],
                                                "asperui_values": [
                                                    "00",
                                                    "01"
                                                ],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 0,
                                                    "max": 0
                                                }
                                            },
                                            {
                                                "default_name": "Terminator",
                                                "value": "0A",
                                                "Field_description": "Terminator",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 3,
                                                "ui_type": "None"
                                            }
                                        ],
                                        "response": [],
                                        "error": []
                                    }
                                },
                                {
                                    "frame": {
                                        "name": "Error Code",
                                        "multiple_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "trigger_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "commands": [
                                            {
                                                "default_name": "CommandId",
                                                "value": "E3",
                                                "Field_description": "CommandId",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 1,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "errorcode",
                                                "asperui_value": 0,
                                                "value": "00",
                                                "Field_description": "Data",
                                                "type": "Fixed Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 2,
                                                "ui_type": "Drop Down",
                                                "ui_ids": 3,
                                                "asperui": [
                                                    "disable",
                                                    "enable"
                                                ],
                                                "asperui_values": [
                                                    "00",
                                                    "01"
                                                ],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 0,
                                                    "max": 0
                                                }
                                            },
                                            {
                                                "default_name": "Terminator",
                                                "value": "0A",
                                                "Field_description": "Terminator",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 3,
                                                "ui_type": "None"
                                            }
                                        ],
                                        "response": [],
                                        "error": []
                                    }
                                }
                            ],
                            "Page1": [
                                {
                                    "frame": {
                                        "name": "name",
                                        "multiple_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "trigger_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "commands": [
                                            {
                                                "default_name": "name",
                                                "asperui_value": "FAN",
                                                "value": "0000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "String",
                                                "no_of_bytes": 2,
                                                "byte_start_position": 1,
                                                "ui_type": "Text",
                                                "ui_ids": 1,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 1,
                                                "display_value": {
                                                    "min": 0,
                                                    "max": 6
                                                }
                                            }
                                        ],
                                        "response": [],
                                        "error": []
                                    }
                                },
                                {
                                    "frame": {
                                        "name": "power",
                                        "multiple_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "trigger_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "commands": [
                                            {
                                                "default_name": "CommandId",
                                                "value": "A1",
                                                "Field_description": "CommandId",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 1,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "Function Code",
                                                "value": "C2",
                                                "Field_description": "Function Code",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 2,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "power",
                                                "asperui_value": 1,
                                                "value": "01",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 3,
                                                "ui_type": "Toggle Switch",
                                                "ui_ids": 2,
                                                "asperui": [
                                                    "false",
                                                    "true"
                                                ],
                                                "asperui_values": [
                                                    "00",
                                                    "01"
                                                ],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 0,
                                                    "max": 0
                                                }
                                            },
                                            {
                                                "default_name": "Terminator",
                                                "value": "0A",
                                                "Field_description": "Terminator",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 4,
                                                "ui_type": "None"
                                            }
                                        ],
                                        "response": [],
                                        "error": []
                                    }
                                },
                                {
                                    "frame": {
                                        "name": "Speed",
                                        "multiple_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "trigger_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "commands": [
                                            {
                                                "default_name": "CommandId",
                                                "value": "A1",
                                                "Field_description": "CommandId",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 1,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "Function Code",
                                                "value": "C0",
                                                "Field_description": "Function Code",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 2,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "Speed",
                                                "asperui_value": 5,
                                                "value": "05",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 3,
                                                "ui_type": "Slider",
                                                "ui_ids": 3,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 1,
                                                "display_value": {
                                                    "min": 1,
                                                    "max": 5
                                                }
                                            },
                                            {
                                                "default_name": "Terminator",
                                                "value": "0A",
                                                "Field_description": "Terminator",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 4,
                                                "ui_type": "None"
                                            }
                                        ],
                                        "response": [],
                                        "error": []
                                    }
                                },
                                {
                                    "frame": {
                                        "name": "Led Color",
                                        "multiple_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "trigger_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "commands": [
                                            {
                                                "default_name": "CommandId",
                                                "value": "A1",
                                                "Field_description": "CommandId",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 1,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "Function Code",
                                                "value": "C3",
                                                "Field_description": "Function Code",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 2,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "Led Color",
                                                "asperui_value": 0,
                                                "value": "00",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 3,
                                                "ui_type": "Hue Slider Custom",
                                                "ui_ids": 4,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 1,
                                                "display_value": {
                                                    "min": 0,
                                                    "max": 6
                                                }
                                            },
                                            {
                                                "default_name": "Terminator",
                                                "value": "0A",
                                                "Field_description": "Terminator",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 4,
                                                "ui_type": "None"
                                            }
                                        ],
                                        "response": [],
                                        "error": []
                                    }
                                },
                                {
                                    "frame": {
                                        "name": "Direction",
                                        "multiple_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "trigger_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "commands": [
                                            {
                                                "default_name": "CommandId",
                                                "value": "A1",
                                                "Field_description": "CommandId",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 1,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "Function Code",
                                                "value": "C0",
                                                "Field_description": "Function Code",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 2,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "Direction",
                                                "asperui_value": 1,
                                                "value": "01",
                                                "Field_description": "Data",
                                                "type": "Fixed Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 3,
                                                "ui_type": "Drop Down",
                                                "ui_ids": 5,
                                                "asperui": [
                                                    "0",
                                                    "1"
                                                ],
                                                "asperui_values": [
                                                    "08",
                                                    "08"
                                                ],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 0,
                                                    "max": 0
                                                }
                                            },
                                            {
                                                "default_name": "Terminator",
                                                "value": "0A",
                                                "Field_description": "Terminator",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 4,
                                                "ui_type": "None"
                                            }
                                        ],
                                        "response": [],
                                        "error": []
                                    }
                                },
                                {
                                    "frame": {
                                        "name": "Led",
                                        "multiple_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "trigger_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "commands": [
                                            {
                                                "default_name": "CommandId",
                                                "value": "A1",
                                                "Field_description": "CommandId",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 1,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "Function Code",
                                                "value": "C3",
                                                "Field_description": "Function Code",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 2,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "Led",
                                                "asperui_value": 7,
                                                "value": "07",
                                                "Field_description": "Data",
                                                "type": "Fixed Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 3,
                                                "ui_type": "Toggle Switch",
                                                "ui_ids": 6,
                                                "asperui": [
                                                    "false",
                                                    "true"
                                                ],
                                                "asperui_values": [
                                                    "07",
                                                    "00"
                                                ],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 0,
                                                    "max": 0
                                                }
                                            },
                                            {
                                                "default_name": "Terminator",
                                                "value": "0A",
                                                "Field_description": "Terminator",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 4,
                                                "ui_type": "None"
                                            }
                                        ],
                                        "response": [],
                                        "error": []
                                    }
                                },
                                {
                                    "frame": {
                                        "name": "Current",
                                        "multiple_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "trigger_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "commands": [
                                            {
                                                "default_name": "Current",
                                                "asperui_value": 1.2109375,
                                                "value": "3F9B0000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "Float",
                                                "no_of_bytes": 4,
                                                "byte_start_position": 1,
                                                "ui_type": "Text",
                                                "ui_ids": 7,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 0,
                                                    "max": 0
                                                }
                                            }
                                        ],
                                        "response": [],
                                        "error": []
                                    }
                                },
                                {
                                    "frame": {
                                        "name": "Voltage",
                                        "multiple_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "trigger_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "commands": [
                                            {
                                                "default_name": "Voltage",
                                                "asperui_value": 25.125,
                                                "value": "41C90000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "Float",
                                                "no_of_bytes": 4,
                                                "byte_start_position": 1,
                                                "ui_type": "Text",
                                                "ui_ids": 8,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 0,
                                                    "max": 0
                                                }
                                            }
                                        ],
                                        "response": [],
                                        "error": []
                                    }
                                },
                                {
                                    "frame": {
                                        "name": "rpm",
                                        "multiple_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "trigger_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "commands": [
                                            {
                                                "default_name": "RPM",
                                                "asperui_value": 20,
                                                "value": "0014",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 2,
                                                "byte_start_position": 1,
                                                "ui_type": "Text",
                                                "ui_ids": 9,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 0,
                                                    "max": 0
                                                }
                                            }
                                        ],
                                        "response": [],
                                        "error": []
                                    }
                                },
                                {
                                    "frame": {
                                        "name": "Get status",
                                        "multiple_ui": [
                                            "false",
                                            "true",
                                            "false"
                                        ],
                                        "trigger_ui": [
                                            "true",
                                            "false",
                                            "false"
                                        ],
                                        "commands": [
                                            {
                                                "default_name": "CommandId",
                                                "value": "A1",
                                                "Field_description": "CommandId",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 1,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "Function Code",
                                                "value": "E7",
                                                "Field_description": "Function Code",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 2,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "Terminator",
                                                "value": "0A",
                                                "Field_description": "Terminator",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 3,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "Get status",
                                                "value": 0,
                                                "Field_description": "Trigger",
                                                "no_of_bytes": 0,
                                                "byte_start_position": 0,
                                                "ui_type": "Auto Trigger with Timer",
                                                "ui_description": "Read/Write",
                                                "ui_ids": 0
                                            }
                                        ],
                                        "response": [
                                            {
                                                "default_name": "CommandId",
                                                "value": "DE",
                                                "Field_description": "CommandId",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 1,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "Function Code",
                                                "value": "E7",
                                                "Field_description": "Function Code",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 2,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "power",
                                                "asperui_value": 1,
                                                "value": "01",
                                                "Field_description": "Data",
                                                "type": "Fixed Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 3,
                                                "ui_type": "Toggle Switch",
                                                "ui_ids": 2,
                                                "asperui": [
                                                    "false",
                                                    "true"
                                                ],
                                                "asperui_values": [
                                                    "00",
                                                    "01"
                                                ],
                                                "ui_description": "Read",
                                                "slider_step_value": 0
                                            },
                                            {
                                                "default_name": "Speed",
                                                "asperui_value": 5,
                                                "value": "05",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 4,
                                                "ui_type": "Slider",
                                                "ui_ids": 3,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 1
                                            },
                                            {
                                                "default_name": "Direction",
                                                "asperui_value": 1,
                                                "value": "01",
                                                "Field_description": "Data",
                                                "type": "Fixed Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 5,
                                                "ui_type": "Drop Down",
                                                "ui_ids": 5,
                                                "asperui": [
                                                    "00",
                                                    "01"
                                                ],
                                                "asperui_values": [
                                                    "08",
                                                    "08"
                                                ],
                                                "ui_description": "Read",
                                                "slider_step_value": 0
                                            },
                                            {
                                                "default_name": "Led Color",
                                                "asperui_value": 0,
                                                "value": "00",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 6,
                                                "ui_type": "Hue Slider",
                                                "ui_ids": 4,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 1
                                            },
                                            {
                                                "default_name": "Lamp",
                                                "asperui_value": 0,
                                                "value": "00",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 7,
                                                "ui_type": "None",
                                                "ui_ids": 6,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 0
                                            },
                                            {
                                                "default_name": "Timer",
                                                "asperui_value": 0,
                                                "value": "00",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 8,
                                                "ui_type": "None",
                                                "ui_ids": 0,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 0
                                            },
                                            {
                                                "default_name": "DimmingLevel",
                                                "asperui_value": 4,
                                                "value": "04",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 9,
                                                "ui_type": "None",
                                                "ui_ids": 0,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 0
                                            },
                                            {
                                                "default_name": "Fan_enable/disable",
                                                "asperui_value": 0,
                                                "value": "00",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 10,
                                                "ui_type": "None",
                                                "ui_ids": 0,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 0
                                            },
                                            {
                                                "default_name": "Remote_lock/unlock",
                                                "asperui_value": 0,
                                                "value": "00",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 11,
                                                "ui_type": "None",
                                                "ui_ids": 0,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 0
                                            },
                                            {
                                                "default_name": "RPM",
                                                "asperui_value": 330,
                                                "value": "014a",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 2,
                                                "byte_start_position": 12,
                                                "ui_type": "Text",
                                                "ui_ids": 9,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 0
                                            },
                                            {
                                                "default_name": "Watt",
                                                "asperui_value": 41,
                                                "value": "42240000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "Float",
                                                "no_of_bytes": 4,
                                                "byte_start_position": 14,
                                                "ui_type": "Text",
                                                "ui_ids": 0,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 0
                                            },
                                            {
                                                "default_name": "Current",
                                                "asperui_value": 3,
                                                "value": "40400000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "Float",
                                                "no_of_bytes": 4,
                                                "byte_start_position": 18,
                                                "ui_type": "Text",
                                                "ui_ids": 7,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 0
                                            },
                                            {
                                                "default_name": "Voltage",
                                                "asperui_value": 41,
                                                "value": "42240000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "Float",
                                                "no_of_bytes": 4,
                                                "byte_start_position": 22,
                                                "ui_type": "Text",
                                                "ui_ids": 8,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 0
                                            },
                                            {
                                                "default_name": "vacrms",
                                                "asperui_value": 45320000,
                                                "value": "4C2CE1D0",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "Float",
                                                "no_of_bytes": 4,
                                                "byte_start_position": 26,
                                                "ui_type": "None",
                                                "ui_ids": 0,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 0
                                            },
                                            {
                                                "default_name": "Terminator",
                                                "value": "0A",
                                                "Field_description": "Terminator",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 30,
                                                "ui_type": "None"
                                            }
                                        ],
                                        "error": []
                                    }
                                }
                            ],
                            "Page2": [
                                {
                                    "frame": {
                                        "name": "tuning",
                                        "multiple_ui": [
                                            "true",
                                            "false",
                                            "false"
                                        ],
                                        "trigger_ui": [
                                            "true",
                                            "false",
                                            "false"
                                        ],
                                        "commands": [
                                            {
                                                "default_name": "CommandId",
                                                "value": "A1",
                                                "Field_description": "CommandId",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 1,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "Function Code",
                                                "value": "F7",
                                                "Field_description": "Function Code",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 2,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "Resistance",
                                                "asperui_value": 0,
                                                "value": "00000000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "Float",
                                                "no_of_bytes": 4,
                                                "byte_start_position": 3,
                                                "ui_type": "Text",
                                                "ui_ids": 5,
                                                "asperui": [],
                                                "asperui_values": [
                                                    "2.0"
                                                ],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 0.1,
                                                    "max": 50
                                                }
                                            },
                                            {
                                                "default_name": "Imin",
                                                "asperui_value": 0,
                                                "value": "00000000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "Float",
                                                "no_of_bytes": 4,
                                                "byte_start_position": 7,
                                                "ui_type": "Text",
                                                "ui_ids": 6,
                                                "asperui": [],
                                                "asperui_values": [
                                                    "0.00822"
                                                ],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 0.002,
                                                    "max": 1
                                                }
                                            },
                                            {
                                                "default_name": "Imax",
                                                "asperui_value": 0,
                                                "value": "00000000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "Float",
                                                "no_of_bytes": 4,
                                                "byte_start_position": 11,
                                                "ui_type": "Text",
                                                "ui_ids": 7,
                                                "asperui": [],
                                                "asperui_values": [
                                                    "0.00769"
                                                ],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 0.002,
                                                    "max": 1
                                                }
                                            },
                                            {
                                                "default_name": "Frequence",
                                                "asperui_value": 0,
                                                "value": "00000000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 4,
                                                "byte_start_position": 15,
                                                "ui_type": "Text",
                                                "ui_ids": 8,
                                                "asperui": [],
                                                "asperui_values": [
                                                    "15000"
                                                ],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 5000,
                                                    "max": 25000
                                                }
                                            },
                                            {
                                                "default_name": "PolePairs",
                                                "asperui_value": 0,
                                                "value": "00",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 19,
                                                "ui_type": "Text",
                                                "ui_ids": 9,
                                                "asperui": [],
                                                "asperui_values": [
                                                    "16"
                                                ],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 2,
                                                    "max": 40
                                                }
                                            },
                                            {
                                                "default_name": "StartupCurrent",
                                                "asperui_value": 0,
                                                "value": "00000000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "Float",
                                                "no_of_bytes": 4,
                                                "byte_start_position": 20,
                                                "ui_type": "Text",
                                                "ui_ids": 10,
                                                "asperui": [],
                                                "asperui_values": [
                                                    "0.01"
                                                ],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 0.009,
                                                    "max": 0.5
                                                }
                                            },
                                            {
                                                "default_name": "MaxCurrent",
                                                "asperui_value": 0,
                                                "value": "00000000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "Float",
                                                "no_of_bytes": 4,
                                                "byte_start_position": 24,
                                                "ui_type": "Text",
                                                "ui_ids": 11,
                                                "asperui": [],
                                                "asperui_values": [
                                                    "3.0"
                                                ],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 0.1,
                                                    "max": 3
                                                }
                                            },
                                            {
                                                "default_name": "MinRpm",
                                                "asperui_value": 0,
                                                "value": "00000000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 4,
                                                "byte_start_position": 28,
                                                "ui_type": "Text",
                                                "ui_ids": 12,
                                                "asperui": [],
                                                "asperui_values": [
                                                    "300"
                                                ],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 300,
                                                    "max": 3000
                                                }
                                            },
                                            {
                                                "default_name": "MaxRpm",
                                                "asperui_value": 0,
                                                "value": "00000000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 4,
                                                "byte_start_position": 32,
                                                "ui_type": "Text",
                                                "ui_ids": 13,
                                                "asperui": [],
                                                "asperui_values": [
                                                    "2805"
                                                ],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 300,
                                                    "max": 3000
                                                }
                                            },
                                            {
                                                "default_name": "CurrentBW",
                                                "asperui_value": 0,
                                                "value": "00000000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 4,
                                                "byte_start_position": 36,
                                                "ui_type": "Text",
                                                "ui_ids": 14,
                                                "asperui": [],
                                                "asperui_values": [
                                                    "1000"
                                                ],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 100,
                                                    "max": 2000
                                                }
                                            },
                                            {
                                                "default_name": "Bemf_freq",
                                                "asperui_value": 0,
                                                "value": "00000000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "Float",
                                                "no_of_bytes": 4,
                                                "byte_start_position": 40,
                                                "ui_type": "Text",
                                                "ui_ids": 15,
                                                "asperui": [],
                                                "asperui_values": [
                                                    "10.1"
                                                ],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 1,
                                                    "max": 50
                                                }
                                            },
                                            {
                                                "default_name": "Bemf_Volt",
                                                "asperui_value": 0,
                                                "value": "00000000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "Float",
                                                "no_of_bytes": 4,
                                                "byte_start_position": 44,
                                                "ui_type": "Text",
                                                "ui_ids": 16,
                                                "asperui": [],
                                                "asperui_values": [
                                                    "10.4"
                                                ],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 1,
                                                    "max": 40
                                                }
                                            },
                                            {
                                                "default_name": "Speed1",
                                                "asperui_value": 0,
                                                "value": "0000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 2,
                                                "byte_start_position": 48,
                                                "ui_type": "Text",
                                                "ui_ids": 17,
                                                "asperui": [],
                                                "asperui_values": [
                                                    "1200"
                                                ],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 300,
                                                    "max": 3000
                                                }
                                            },
                                            {
                                                "default_name": "Speed2",
                                                "asperui_value": 0,
                                                "value": "00000000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 4,
                                                "byte_start_position": 50,
                                                "ui_type": "Text",
                                                "ui_ids": 18,
                                                "asperui": [],
                                                "asperui_values": [
                                                    "1650"
                                                ],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 300,
                                                    "max": 3000
                                                }
                                            },
                                            {
                                                "default_name": "Speed3",
                                                "asperui_value": 0,
                                                "value": "00000000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 4,
                                                "byte_start_position": 54,
                                                "ui_type": "Text",
                                                "ui_ids": 19,
                                                "asperui": [],
                                                "asperui_values": [
                                                    "1950"
                                                ],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 300,
                                                    "max": 3000
                                                }
                                            },
                                            {
                                                "default_name": "Speed4",
                                                "asperui_value": 0,
                                                "value": "0000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 2,
                                                "byte_start_position": 58,
                                                "ui_type": "Text",
                                                "ui_ids": 20,
                                                "asperui": [],
                                                "asperui_values": [
                                                    "2400"
                                                ],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 300,
                                                    "max": 3000
                                                }
                                            },
                                            {
                                                "default_name": "Terminator",
                                                "value": "0A",
                                                "Field_description": "Terminator",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 60,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "OK",
                                                "value": "",
                                                "Field_description": "Trigger",
                                                "no_of_bytes": 0,
                                                "byte_start_position": 0,
                                                "ui_type": "Button",
                                                "ui_description": "Read/Write",
                                                "ui_ids": 21
                                            }
                                        ],
                                        "response": [],
                                        "error": []
                                    }
                                }
                            ],
                            "Page3": [
                                {
                                    "frame": {
                                        "name": "Send Data",
                                        "multiple_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "trigger_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "commands": [
                                            {
                                                "default_name": "SendData",
                                                "asperui_value": "",
                                                "value": "0000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "String",
                                                "no_of_bytes": 2,
                                                "byte_start_position": 1,
                                                "ui_type": "Text",
                                                "ui_ids": 1,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 0,
                                                    "max": 0
                                                }
                                            }
                                        ],
                                        "response": [],
                                        "error": []
                                    }
                                },
                                {
                                    "frame": {
                                        "name": "Command Get Status",
                                        "multiple_ui": [
                                            "false",
                                            "true",
                                            "false"
                                        ],
                                        "trigger_ui": [
                                            "true",
                                            "false",
                                            "false"
                                        ],
                                        "commands": [
                                            {
                                                "default_name": "CommandId",
                                                "value": "A1",
                                                "Field_description": "CommandId",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 1,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "Function Code",
                                                "value": "E7",
                                                "Field_description": "Function Code",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 2,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "Terminator",
                                                "value": "0A",
                                                "Field_description": "Terminator",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 3,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "Cmd Get Status",
                                                "value": "",
                                                "Field_description": "Trigger",
                                                "no_of_bytes": 0,
                                                "byte_start_position": 0,
                                                "ui_type": "Button",
                                                "ui_description": "Read/Write",
                                                "ui_ids": 1
                                            }
                                        ],
                                        "response": [
                                            {
                                                "default_name": "CommandId",
                                                "value": "DE",
                                                "Field_description": "CommandId",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 1,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "Function Code",
                                                "value": "E7",
                                                "Field_description": "Function Code",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 2,
                                                "ui_type": "None"
                                            },
                                            {
                                                "default_name": "power",
                                                "asperui_value": 1,
                                                "value": "01",
                                                "Field_description": "Data",
                                                "type": "Fixed Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 3,
                                                "ui_type": "Text",
                                                "ui_ids": 4,
                                                "asperui": [
                                                    "false",
                                                    "true"
                                                ],
                                                "asperui_values": [
                                                    "00",
                                                    "01"
                                                ],
                                                "ui_description": "Read",
                                                "slider_step_value": 0
                                            },
                                            {
                                                "default_name": "Speed",
                                                "asperui_value": 5,
                                                "value": "05",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 4,
                                                "ui_type": "Text",
                                                "ui_ids": 4,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 1
                                            },
                                            {
                                                "default_name": "Direction",
                                                "asperui_value": 1,
                                                "value": "01",
                                                "Field_description": "Data",
                                                "type": "Fixed Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 5,
                                                "ui_type": "Text",
                                                "ui_ids": 4,
                                                "asperui": [
                                                    "00",
                                                    "01"
                                                ],
                                                "asperui_values": [
                                                    "08",
                                                    "08"
                                                ],
                                                "ui_description": "Read",
                                                "slider_step_value": 0
                                            },
                                            {
                                                "default_name": "Led Color",
                                                "asperui_value": 0,
                                                "value": "00",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 6,
                                                "ui_type": "Text",
                                                "ui_ids": 4,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 1
                                            },
                                            {
                                                "default_name": "Lamp",
                                                "asperui_value": 0,
                                                "value": "00",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 7,
                                                "ui_type": "Text",
                                                "ui_ids": 4,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 0
                                            },
                                            {
                                                "default_name": "Timer",
                                                "asperui_value": 0,
                                                "value": "00",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 8,
                                                "ui_type": "Text",
                                                "ui_ids": 4,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 0
                                            },
                                            {
                                                "default_name": "DimmingLevel",
                                                "asperui_value": 4,
                                                "value": "04",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 9,
                                                "ui_type": "Text",
                                                "ui_ids": 4,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 0
                                            },
                                            {
                                                "default_name": "Fan_enable/disable",
                                                "asperui_value": 0,
                                                "value": "00",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 10,
                                                "ui_type": "Text",
                                                "ui_ids": 4,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 0
                                            },
                                            {
                                                "default_name": "Remote_lock/unlock",
                                                "asperui_value": 0,
                                                "value": "00",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 11,
                                                "ui_type": "Text",
                                                "ui_ids": 4,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 0
                                            },
                                            {
                                                "default_name": "RPM",
                                                "asperui_value": 330,
                                                "value": "014a",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 2,
                                                "byte_start_position": 12,
                                                "ui_type": "Text",
                                                "ui_ids": 4,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 0
                                            },
                                            {
                                                "default_name": "Watt",
                                                "asperui_value": 41,
                                                "value": "42240000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "Float",
                                                "no_of_bytes": 4,
                                                "byte_start_position": 14,
                                                "ui_type": "Text",
                                                "ui_ids": 4,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 0
                                            },
                                            {
                                                "default_name": "Current",
                                                "asperui_value": 3,
                                                "value": "40400000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "Float",
                                                "no_of_bytes": 4,
                                                "byte_start_position": 18,
                                                "ui_type": "Text",
                                                "ui_ids": 4,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 0
                                            },
                                            {
                                                "default_name": "Voltage",
                                                "asperui_value": 41,
                                                "value": "42240000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "Float",
                                                "no_of_bytes": 4,
                                                "byte_start_position": 22,
                                                "ui_type": "Text",
                                                "ui_ids": 4,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 0
                                            },
                                            {
                                                "default_name": "vacrms",
                                                "asperui_value": 45320000,
                                                "value": "4C2CE1D0",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "Float",
                                                "no_of_bytes": 4,
                                                "byte_start_position": 26,
                                                "ui_type": "Text",
                                                "ui_ids": 4,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 0
                                            },
                                            {
                                                "default_name": "Terminator",
                                                "value": "00",
                                                "Field_description": "Terminator",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 30,
                                                "ui_type": "None"
                                            }
                                        ],
                                        "error": []
                                    }
                                },
                                {
                                    "frame": {
                                        "name": "Display Log",
                                        "multiple_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "trigger_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "commands": [
                                            {
                                                "default_name": "DisplayLog",
                                                "asperui_value": 0,
                                                "value": "00",
                                                "Field_description": "Data",
                                                "type": "Fixed Value",
                                                "data_type": "UnsignedInt",
                                                "no_of_bytes": 1,
                                                "byte_start_position": 1,
                                                "ui_type": "Button",
                                                "ui_ids": 3,
                                                "asperui": [
                                                    "false",
                                                    "true"
                                                ],
                                                "asperui_values": [
                                                    "00",
                                                    "01"
                                                ],
                                                "ui_description": "Read/Write",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 0,
                                                    "max": 0
                                                }
                                            }
                                        ],
                                        "response": [],
                                        "error": []
                                    }
                                },
                                {
                                    "frame": {
                                        "name": "Display",
                                        "multiple_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "trigger_ui": [
                                            "false",
                                            "false",
                                            "false"
                                        ],
                                        "commands": [
                                            {
                                                "default_name": "Display",
                                                "asperui_value": "",
                                                "value": "0000",
                                                "Field_description": "Data",
                                                "type": "Range Value",
                                                "data_type": "String",
                                                "no_of_bytes": 2,
                                                "byte_start_position": 1,
                                                "ui_type": "Text",
                                                "ui_ids": 4,
                                                "asperui": [],
                                                "asperui_values": [],
                                                "ui_description": "Read",
                                                "slider_step_value": 0,
                                                "display_value": {
                                                    "min": 0,
                                                    "max": 0
                                                }
                                            }
                                        ],
                                        "response": [],
                                        "error": []
                                    }
                                }
                            ]
                        },
                        "primary": "power",
                        "type": "efactor.device.FAN",
                        "brand_logo": "https://efactor.tech/files/brand_logo/efactor.jpg"
                    }
                ],
                "info": {
                    "fw_version": "1.5.1",
                    "model": "EFACT V1.1",
                    "name": null,
                    "type": "WIFI"
                },
                "node_id": "FFFFFFFFFFFFFFFF7EC2000000004200"
            },
            "role": "primary",
            "status": {
                "connectivity": {
                    "connected": "true",
                    "timestamp": 1728106493519
                }
            }
        }
    ],
    "nodes": "FFFFFFFFFFFFFFFF7EC2000000004200"
}';
  */
$data = json_decode($response, true);
//$data = json_decode($jsonResponse, true);
?>
 
<!--?php 
$jsonResponse = '{
    "url": "action=auto_get_nodes_ params",
    "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJwaG9uZV92ZXJpZmllZCI6dHJ1ZSwiY3VzdG9tOnVzZXJfaWQiOiIzMTAiLCJ0b2tlbl91c2UiOiJpZCIsImF1dGhfdGltZSI6MTY2NzAyMjI0MiwiZXhwIjoxNjY3MDI1ODQyLCJpYXQiOjE2NjcwMjIyNDIsInBob25lIjoiNzg5MzMyNTM1MCJ9.hyWXbJ-WP3XwFTslQQaxVzqzHINvC0zREZNpXt6lQF0",
    "node_id": "FFFFFFFFFFFFFFFF8200000000004200",
    "device_id": "FFFFFFFFFFFFFFFF8200000000004200",
    "payload": "DEE7010101050100FF000000963FF600003EAE000041BF0000453300000A",
    "fan_7E000042": {
        "Page1": {
            "power": true,
            "Speed": 4,
            "direction": "1",
            "Led": false,
            "rpm": 150,
            "Current": 0.33984375,
            "Voltage": "23.875",
            "name": "fan",
            "Led Color": 2
        }
    }
}';

$data2 = json_decode($jsonResponse, true);
?-->

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Device UI Components</title>
    <!-- Material CSS & other stylesheets -->
	<!-- Include Material Components for the Web CSS -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/material-components-web/11.0.0/material-components-web.min.css">
	<link rel="stylesheet" href="https://unpkg.com/material-components-web@latest/dist/material-components-web.min.css">
	    <style>
		:root {
		--mdc-theme-secondary: #6200ee;
		}
		.mdc-switch__icon--on, .mdc-switch__icon--off {
			display: none;
		}
		.mdc-switch__focus-ring-wrapper, .mdc-switch__focus-ring {
			display: none !important;
		}
		
		
		/*toggle switch*/
		.toggle-wrapper {
		display: flex;
		align-items: center; /* Vertically centers the label and toggle */
		justify-content: space-between; /* Puts maximum space between label and switch */
		}

		.toggle-label {
			flex-grow: 1; /* Allows the label to take up available space */
			margin-right: 20px; /* Ensures some space between the label and the switch */
		}

        /* Ensure top app bar has enough contrast */
        .mdc-top-app-bar {
            background-color: #6200ee;
            color: white;
        }
        /* Add padding to the main content to avoid being hidden by the app bar */
        .main-content {
            padding-top: 64px; /* Adjust based on the height of your app bar */
        }
		   .mdc-slider {
            width: 80%; /* Adjust this to fit your layout */
        }
		.my-custom-media {
			position: relative;
			width: 100%;
			padding-top: 200%; /* 4:3 Aspect Ratio */
			background-size: cover; /* Cover the entire area of the element */
			background-position: center; /* Center the background image */
		  }
       /* Custom CSS for spacing */
        .label-container {
            flex-grow: 1;
            display: flex;
            align-items: center;
            margin-right: 20px; /* Adjust this value to increase or decrease the distance */
        }
        .mdc-select {
            flex-grow: 2; /* Allows the select to fill the remaining space */
        }
		
		.mdc-card #colorPaletteBar {
			/* Your styles */
			
			width: 100%;
			height: 10px;
			background: linear-gradient(to right, 
				#ff0000, #ffff00, #00ff00, #00ffff, #0000ff, #ff00ff, #ff0000, #ffffff);
			position: relative;


		}

		 .mdc-card .colorPaletteBar {
			position: relative;
			width: 100%;
			height: 20px;
			background: linear-gradient(to right, 
				#ff0000, #ffff00, #00ff00, #00ffff, #0000ff, #ff00ff, #ff0000,  #ffffff);
		}

		.mdc-card .colorPaletteBar .selector {
			width: 35px;
			height: 35px;
			position: absolute;
			border-radius: 50%;
			background-color: #ff0000; /* Initial color */
			top: 9px;
			left: 0;
			transform: translate(-50%, -50%);
			cursor: pointer;
		}

	 /* Add the .button-wrapper and .round-button styles here */
				.button-wrapper {
			display: inline-flex;
			justify-content: center;
			align-items: center;
			padding: 8px; /* Controls the size of the outer circle */
			border-radius: 50%;
			background: rgba(100, 100, 255, 0.2); /* Adjust the background color and opacity as needed */
		}

		.round-button {
			/* Add your existing styles here, without the box-shadow */
			transition: transform 0.1s; /* Keep the transform transition */
		}

		.round-button:active {
			transform: scale(0.9);
			/* No need to adjust the box-shadow here since we're using a wrapper */
		}
		.round-button {
			display: inline-flex;
			justify-content: center;
			align-items: center;
			width: 30px;
			height: 30px;
			border-radius: 50%;
			background-color: #6200ee;
			color: white;
			border: none;
			cursor: pointer;
			outline: none;
			user-select: none;
			transition: transform 0.1s; /* Transition for the transform property */
		}

		.round-button:active {
			transform: scale(0.9); /* Slightly reduce the size when active/pressed */
		}
       </style>
</head>




<body>
<div class="mdc-drawer-app-content">
    <header class="mdc-top-app-bar">
        <div class="mdc-top-app-bar__row">
            <section class="mdc-top-app-bar__section mdc-top-app-bar__section--align-start">
                <span class="material-icons mdc-top-app-bar__navigation-icon">menu</span>
                <span class="mdc-top-app-bar__title">Efactor SmartThings</span>
            </section>
        </div>
    </header>
	  <!-- Main content starts here -->
	<div class="main-content">
		<div class="mdc-layout-grid">
		   <div class="mdc-layout-grid__inner">
				<!--?php
			usort($components, function($a, $b) {
				return $a['ui_sequence_no'] <=> $b['ui_sequence_no'];
			});
			?-->
			
			<?php foreach ($components as $comp){
			 $node2 = $comp['node_id'];
			 $page = $comp['pageNo'];
             $modelNumber = $comp['modelNumber'];
			// echo $page;
			//  echo $node2;
            // echo $modelNumber;
			} ?>
			
			
	 <?php foreach ($data['node_details'] as $node): ?>
	  <?php if ($node2 === $node['id']): ?>
 
      <?php  $pages_array = $node['config']['devices'][0]['pages'];
        $params = []; ?>

          <?php      foreach ($pages_array as $pageKey => $pageData) : ?>
           <?php if ($page === $pageKey): ?>
         <?php  foreach ($pageData as $frame) :  ?>
         <?php foreach ($frame['frame']['commands'] as $component) : ?>
          <?php if ($component['Field_description'] === "Data" && $component['ui_type'] !== "None"): ?>
    <?php
   
  $cmd_names = explode(',', $component['Field_description']);
   
    $ui_types = explode(',', $component['ui_type']);
    $ui_permissions = explode(',', $component['ui_description']);
    $ui_datatypes = explode(',', $component['data_type']);
   // $multi_ui =  $component['cmd_multipleui'];
   // $trigger_ui =  $component['cmd_triggerui'];
  //  $page =  $component['page_names'];

    // Command to find, dynamically based on application logic
    $command_to_find = "Data"; // Change this as needed

    // Find the position of the command in the command list
    $position = array_search($command_to_find, $cmd_names);
 
    // Initialize variables to store UI type and other parameters, defaulting to an empty string if not found
    $ui_type = '';
    $ui_permission = '';
    $default_name = '';
    $parameter_id = ''; // Assuming this is a unique identifier for each parameter
    $slider_step = '';
    $range_min = '';
    $range_max = '';

    // Retrieve the corresponding UI type and other parameters using the position
    if ($position !== false) {
        $ui_type = isset($ui_types[$position]) ? $ui_types[$position] : '';
        $default_name = isset($component['default_name']) ? $component['default_name'] : '';
        $parameter_id = isset($component['parameter_id']) ? $component['parameter_id'] : '';
        $slider_step = isset($component['cmd_sliderstepvalue']) ? $component['cmd_sliderstepvalue'] : '';
        $range_min = isset($component['display_value']['min']) ? $component['display_value']['min'] : '';
        $range_max = isset($component['display_value']['max']) ? $component['display_value']['max']: '';
    }
    
    ?>
<?php

 if($data2['url'] == 'action=auto_get_nodes_params'){
$params = [];
 
if (isset($data2['node_id']) && $data2['node_id'] === $node2) {
    $params = [];

    foreach ($data2 as $key => $value) {
        if (is_array($value) && isset($value[$page])) {
            $params = $value[$page];
            break;  
        }
    }

} else {
    echo " ";
}
  
}else{
$pages_array = null;
foreach ($data['node_details'] as $node) {
        $pages_array = $node['config']['devices'][0]['pages'];
        $params = [];
foreach ($pages_array as $page) {
    foreach ($page as $frame) {
        foreach ($frame['frame']['commands'] as $command) {
            if ($command['Field_description'] === "Data" && $command['ui_type'] === "Drop Down") {
            $params[$command['default_name']] = $command['value'] ?? null;
        }elseif($command['Field_description'] === "Data"){
        $params[$command['default_name']] = $command['asperui_value'] ?? null;
        }elseif($command['Field_description'] === "Data" && $command['ui_type'] === "Toggle Switch"){
        $params[$command['default_name']] = $command['value'] ?? null;
        }else{
        echo "";
        }
        }
    }
}
//print_r($params);
        break; 
}
}
 ?>
 

	
                 <div class="mdc-layout-grid__cell mdc-layout-grid__cell--span-10">
    <div class="mdc-card" style="margin-top:20px;margin-bottom:20px;background-color:#f1f0ff;padding:16px;">
        <?php if ($ui_type === 'Toggle Switch' && $component['default_name'] === 'Led'): ?>
            <div class="toggle-wrapper">
             <?php
$ui_dropdown = $component['asperui'];  

$ui_dropdown_value = $component['asperui_values'];  

$dropdown_map = array_combine($ui_dropdown_value,$ui_dropdown);
 
$value2 = isset($params[$component['default_name']]) ? $params[$component['default_name']] : '';
if ( $value2 === false) {
    $value3 = "07";
} elseif ( $value2 === true) {
    $value3 = "00";
}elseif (empty($value2)) {
    $value3 = "07";
} else{
$value3 = "0" . $value2;
}

$value = isset($dropdown_map[$value3]) ? $dropdown_map[$value3] : ' ';

 
 // echo $value3;
 // print_r($dropdown_map);
?>
                <p></p>
                <span class="spacer" style="display: inline-block; width:10px;"></span> <!-- Spacer element -->
                <label class="toggle-label" for="<?= esc($component['default_name']); ?>"><?= esc($component['default_name']); ?></label>
                <div class="mdc-switch" data-switch-id="<?= esc($component['default_name']); ?>">
                    <div class="mdc-switch__track"></div>
                    <div class="mdc-switch__thumb-underlay">
                        <div class="mdc-switch__thumb">
                  <input type="checkbox" id="<?= esc($component['default_name']); ?>" class="mdc-switch__native-control" role="switch"
            <?= isset($params[$component['default_name']]) && $params[$component['default_name']] ? 'checked' : ''; ?>>
                        </div>
                    </div>
                    <div class="mdc-switch__ripple"></div>
                </div>
                <span id="switchValueDisplay-<?= esc($component['default_name']); ?>" class="switch-status" style="margin-left: 16px;">
                    <?php
                       echo isset($params[$component['default_name']]) &&  $params[$component['default_name']] ? 'ON' : 'OFF'; 
                    ?>
                </span>
            </div>

<!----------------------------------------------------------------------------------------------------------------------->

 <?php elseif ($ui_type === 'Toggle Switch' && $component['default_name'] != 'Led'): ?>
            <div class="toggle-wrapper">
             <?php
$ui_dropdown = $component['asperui'];  

$ui_dropdown_value = $component['asperui_values'];  

$dropdown_map = array_combine($ui_dropdown_value,$ui_dropdown);
 
$value2 = isset($params[$component['default_name']]) ? $params[$component['default_name']] : '';
if (empty($value2)) {
    $value3 = "00";
} else {
    $value3 = "0" . $value2;
}

$value = isset($dropdown_map[$value3]) ? $dropdown_map[$value3] : ' ';

 
 // echo $value;
 //print_r($dropdown_map);
?>
                <p></p>
                <span class="spacer" style="display: inline-block; width:10px;"></span> <!-- Spacer element -->
                <label class="toggle-label" for="<?= esc($component['default_name']); ?>"><?= esc($component['default_name']); ?></label>
                <div class="mdc-switch" data-switch-id="<?= esc($component['default_name']); ?>">
                    <div class="mdc-switch__track"></div>
                    <div class="mdc-switch__thumb-underlay">
                        <div class="mdc-switch__thumb">
                  <input type="checkbox" id="<?= esc($component['default_name']); ?>" class="mdc-switch__native-control" role="switch"
            <?= isset($params[$component['default_name']]) && $params[$component['default_name']] ? 'checked' : ''; ?>>
                        </div>
                    </div>
                    <div class="mdc-switch__ripple"></div>
                </div>
                <span id="switchValueDisplay-<?= esc($component['default_name']); ?>" class="switch-status" style="margin-left: 16px;">
                    <?php
                       echo isset($params[$component['default_name']]) &&  $params[$component['default_name']] ? 'ON' : 'OFF'; 
                    ?>
                </span>
            </div>

<!----------------------------------------------------------------------------------------------------------------------->


 <?php elseif ($ui_type === 'Slider'||$ui_type === 'Brightness Slider'||$ui_type === 'CCT Slider'||$ui_type === 'Saturation Slider' ): ?>
			<?php $ui_step_value=explode(',',$component['slider_step_value']);
				$ui_range_min_value=explode(',', $component['display_value']['min']);
                                $ui_range_max_value=explode(',', $component['display_value']['max']);
									
		// Retrieve the corresponding UI type using the position
		if ($position !== false && isset($ui_step_value[$position])) {
			$ui_step = $ui_step_value[$position];
		}
			// Retrieve the corresponding UI type using the position
		if ($position !== false && isset($ui_range_min_value[$position])) {
			$ui_range_min = $ui_range_min_value[$position];
		}
		
			// Retrieve the corresponding UI type using the position
		if ($position !== false && isset($ui_range_max_value[$position])) {
			$ui_range_max = $ui_range_max_value[$position];
                   
			}
			/*$ui_step =0.01;
			$ui_cmd_value = 0.41;
			$ui_range_min = 0.4;
			$ui_range_max = 0.7;*/

/*$ui_step = 1; // 0.01 scaled by 100
$ui_cmd_value = 41; // 0.41 scaled by 100
$ui_range_min = 40; // 0.4 scaled by 100
$ui_range_max = 70; // 0.7 scaled by 100*/

$ui_cmd_value =$ui_range_min ;
				
							?>
							
							
			<div style="display: flex; align-items: center; justify-content: space-between;">
			<div style="flex-grow: 1; display: flex; align-items: center;">
				<!-- Label for the slider -->
			<label class="mdc-typography--subtitle2"  for="<?= esc($component['default_name']); ?>"><?= esc($component['default_name']); ?></label>
   
								<!-- Slider Component -->
<div class="mdc-slider" style="flex-grow: 1; margin: 16px;" id="slider-<?= esc($component['default_name']); ?>">
    <input class="mdc-slider__input" type="range" min="<?= esc($ui_range_min); ?>" max="<?= esc($ui_range_max); ?>"
           value="<?= esc($ui_cmd_value); ?>" step="<?= esc($ui_step); ?>"
           aria-labelledby="label-<?= esc($component['default_name']); ?>"
            oninput="updateSliderValue(this.value,'<?= esc($component['default_name']); ?>')"> <!-- Call JavaScript function on input event -->
 
 
    <div class="mdc-slider__track">
        <div class="mdc-slider__track--inactive"></div>
        <div class="mdc-slider__track--active">
            <div class="mdc-slider__track--active_fill"></div>
        </div>
    </div>
    <div class="mdc-slider__thumb">
        <div class="mdc-slider__thumb-knob"></div>
    </div>
</div>

<?php
 
$value = isset($params[$component['default_name']]) ? $params[$component['default_name']] : '';
?>

<span id="sliderValueDisplay-<?= esc($component['default_name']); ?>" class="mdc-typography--subtitle2" style="margin-left: 23px;"> <?= esc($value); ?></span>
						</div>
						<!----------------------------------------------------------------------------------------------------------------------->

 <?php elseif ($ui_type === 'Airflow Slider' ): ?>
			<?php $ui_step_value=explode(',',$component['slider_step_value']);
				$ui_range_min_value=explode(',', $component['display_value']['min']);
                                $ui_range_max_value=explode(',', $component['display_value']['max']);
									
		// Retrieve the corresponding UI type using the position
		if ($position !== false && isset($ui_step_value[$position])) {
			$ui_step = $ui_step_value[$position];
		}
			// Retrieve the corresponding UI type using the position
		if ($position !== false && isset($ui_range_min_value[$position])) {
			$ui_range_min = $ui_range_min_value[$position];
		}
		
			// Retrieve the corresponding UI type using the position
		if ($position !== false && isset($ui_range_max_value[$position])) {
			$ui_range_max = $ui_range_max_value[$position];
                   
			}
			/*$ui_step =0.01;
			$ui_cmd_value = 0.41;
			$ui_range_min = 0.4;
			$ui_range_max = 0.7;*/

/*$ui_step = 1; // 0.01 scaled by 100
$ui_cmd_value = 41; // 0.41 scaled by 100
$ui_range_min = 40; // 0.4 scaled by 100
$ui_range_max = 70; // 0.7 scaled by 100*/

$ui_cmd_value =$ui_range_min ;
							?>
							
							
			<div style="display: flex; align-items: center; justify-content: space-between;">
			<div style="flex-grow: 1; display: flex; align-items: center;">
				<!-- Label for the slider -->
			<label class="mdc-typography--subtitle2"  for="<?= esc($component['default_name']); ?>"><?= esc($component['default_name']); ?></label>
   
								<!-- Slider Component -->
	 <img style="margin-left:10px;width:80px;height:80px" src="http://localhost/factor_17-05/files/home/lowspd.png">
<div class="mdc-slider" style="flex-grow: 1; margin: 16px;" id="slider-<?= esc($component['default_name']); ?>">
    <input class="mdc-slider__input" type="range" min="<?= esc($ui_range_min); ?>" max="<?= esc($ui_range_max); ?>"
           value="<?= esc($ui_cmd_value); ?>" step="<?= esc($ui_step); ?>"
           aria-labelledby="label-<?= esc($component['default_name']); ?>"
            oninput="updateSliderValue(this.value,'<?= esc($component['default_name']); ?>')"> <!-- Call JavaScript function on input event -->
 <?php
 
$value = isset($params[$component['default_name']]) ? $params[$component['default_name']] : '';
?>
    <div class="mdc-slider__track">
        <div class="mdc-slider__track--inactive"></div>
        <div class="mdc-slider__track--active">
            <div class="mdc-slider__track--active_fill"></div>
        </div>
    </div>
    <div class="mdc-slider__thumb">
        <div class="mdc-slider__thumb-knob"></div>
    </div>
</div>
 
 <img style="margin-left:10px;width:80px;height:80px" src="http://localhost/factor_17-05/files/home/highspd.png">
<span id="sliderValueDisplay-<?= esc($component['default_name']); ?>" class="mdc-typography--subtitle2" style="margin-left: 23px;"> <?= esc($value); ?></span>
						</div>
<!----------------------------------------------------------------------------------------------------------------------->
						
 <?php elseif ($ui_type === 'Drop Down' && $component['default_name'] !== 'Recipe' && $component['default_name'] !== 'direction'): ?>
                  <?php
$ui_dropdown = $component['asperui'];  

$ui_dropdown_value = $component['asperui_values'];  

$dropdown_map = array_combine($ui_dropdown_value,$ui_dropdown);
 
$value2 = isset($params[$component['default_name']]) ? $params[$component['default_name']] : '';
$value3 = $value2; 

$value = isset($dropdown_map[$value3]) ? $dropdown_map[$value3] : ' ';
   
// echo $value3;  
  print_r($dropdown_map);
?>
				 <div style="display: flex; align-items: center; justify-content: space-between;">
				  <div class="label-container">
                        <label class="mdc-typography--subtitle2"  for="<?= esc($component['default_name']); ?>"><?= esc($component['default_name']); ?></label>
						</div>
		<div class="mdc-select mdc-select--filled" id="select-<?= esc($component['default_name']); ?>">
		<div style="background-color:lightgrey" class="mdc-select__anchor"role="button" aria-haspopup="listbox" aria-expanded="false">
									<span class="mdc-select__ripple"></span>
<span class="mdc-select__selected-text"></span>
					 <span class="mdc-select__dropdown-icon">
		<svg class="mdc-select__dropdown-icon-graphic" viewBox="7 10 10 5"focusable="false">$params[$component['default_name']]
	 <polygon class="mdc-select__dropdown-icon-inactive" stroke="none" fill-rule="evenodd" points="7 10 12 15 17 10"></polygon>
	<polygon class="mdc-select__dropdown-icon-active" stroke="none" fill-rule="evenodd" points="7 15 12 10 17 15"></polygon>
				</svg>
				</span>
						</div>
		<div class="mdc-select__menu mdc-menu mdc-menu-surface mdc-menu-surface--fullwidth">
								<?php
							   // Assuming $component['ui_options'] is a string of options separated by commas
								$options = explode(',','ui_dropdown');
								$index = 0; // Initialize a counter variable
								 $selcted_index=0;
								?>
								 
							<ul class="mdc-list" role="listbox">
    <?php $index = 0; ?>
    <?php foreach ($dropdown_map as $option): ?>
        <?php   $isSelected = ($option === $value); ?>
        <li  class="mdc-list-item <?= $isSelected ? 'mdc-list-item--selected' : ''; ?>"   role="option"   aria-selected="<?= $isSelected ? 'true' : 'false'; ?>"  data-value="<?= esc($option); ?>"  >
            <span class="mdc-list-item__ripple"></span>
    <span  class="mdc-list-item__text"><?= esc($option); ?></span>
        </li>
        <?php $index++; ?>
    <?php endforeach; ?>
</ul>
								 
								</div>
							 </div>
						 
						 <!----------------------------------------------------------------------------------------------------------------------->
	
	
	 <?php elseif ($ui_type === 'Drop Down' && $component['default_name'] === 'direction'): ?>
                  <?php
$ui_dropdown = $component['asperui'];  

$ui_dropdown_value = $component['asperui_values'];  

$dropdown_map = array_combine($ui_dropdown_value,$ui_dropdown);
 
$value2 = isset($params[$component['default_name']]) ? $params[$component['default_name']] : '';
$value3 = $value2; 

//$value = isset($dropdown_map[$value3]) ? $dropdown_map[$value3] : ' ';
   $value = $value3;
// echo $value3;  
// print_r($dropdown_map);
$selected_value = $value; // Use $value for comparison

// Initialize static variable to track the toggle state
static $toggle_08 = false; 
?>
				 <div style="display: flex; align-items: center; justify-content: space-between;">
				  <div class="label-container">
                        <label class="mdc-typography--subtitle2"  for="<?= esc($component['default_name']); ?>"><?= esc($component['default_name']); ?></label>
						</div>
		<div class="mdc-select mdc-select--filled" id="select-<?= esc($component['default_name']); ?>">
		<div style="background-color:lightgrey" class="mdc-select__anchor"role="button" aria-haspopup="listbox" aria-expanded="false">
									<span class="mdc-select__ripple"></span>
<span class="mdc-select__selected-text"></span>
					 <span class="mdc-select__dropdown-icon">
		<svg class="mdc-select__dropdown-icon-graphic" viewBox="7 10 10 5"focusable="false">$params[$component['default_name']]
	 <polygon class="mdc-select__dropdown-icon-inactive" stroke="none" fill-rule="evenodd" points="7 10 12 15 17 10"></polygon>
	<polygon class="mdc-select__dropdown-icon-active" stroke="none" fill-rule="evenodd" points="7 15 12 10 17 15"></polygon>
				</svg>
				</span>
						</div>
		<div class="mdc-select__menu mdc-menu mdc-menu-surface mdc-menu-surface--fullwidth">
								<?php
							   // Assuming $component['ui_options'] is a string of options separated by commas
								$options = explode(',','ui_dropdown');
								$index = 0; // Initialize a counter variable
								 $selcted_index=0;
								?>
								 
							<ul class="mdc-list" role="listbox">
    <?php $index = 0; ?>
    <?php foreach ($ui_dropdown as $option): ?>
        <?php  
        if($value === '08'){
        $value = $toggle_08 ? '1' : '0';
         $isSelected = ($option === $value);
        }else{
         $isSelected = ($option === $value);
         } ?>
        <li  class="mdc-list-item <?= $isSelected ? 'mdc-list-item--selected' : ''; ?>"   role="option"   aria-selected="<?= $isSelected ? 'true' : 'false'; ?>"  data-value="<?= esc($option); ?>"  >
            <span class="mdc-list-item__ripple"></span>
    <span  class="mdc-list-item__text"><?= esc($option); ?></span>
        </li>
        <?php $index++; ?>
    <?php endforeach; ?>
</ul>
								 
								</div>
							 </div>
						 
						 <!----------------------------------------------------------------------------------------------------------------------->					 
				  <?php elseif ($ui_type === 'Drop Down' && $component['default_name'] === 'Recipe'): ?>
                  <?php
$ui_dropdown = $component['asperui'];  
 
$asperui_values = $component['asperui_values'];  
$third_bytes = [];

foreach ($asperui_values as $value) {
   
    $third_byte = substr($value, 4, 2);
    $third_bytes[] = $third_byte;
}

$ui_dropdown_value = $third_bytes;

$dropdown_map = array_combine($ui_dropdown_value,$ui_dropdown);
 
$value2 = isset($params[$component['default_name']]) ? $params[$component['default_name']] : '';
 
   if (is_numeric($value2)) {
   $value22 = substr($value2, 4, 2);
$value3 = $value22; 
$value = isset($dropdown_map[$value3]) ? $dropdown_map[$value3] : ' ';
} else {
    $value =  $value2;
}

// echo $value3;  
// print_r($dropdown_map);
?>
				 <div style="display: flex; align-items: center; justify-content: space-between;">
				  <div class="label-container">
                        <label class="mdc-typography--subtitle2"  for="<?= esc($component['default_name']); ?>"><?= esc($component['default_name']); ?></label>
						</div>
		<div class="mdc-select mdc-select--filled" id="select-<?= esc($component['default_name']); ?>">
		<div style="background-color:lightgrey" class="mdc-select__anchor"role="button" aria-haspopup="listbox" aria-expanded="false">
									<span class="mdc-select__ripple"></span>
<span class="mdc-select__selected-text"></span>
					 <span class="mdc-select__dropdown-icon">
		<svg class="mdc-select__dropdown-icon-graphic" viewBox="7 10 10 5"focusable="false">$params[$component['default_name']]
	 <polygon class="mdc-select__dropdown-icon-inactive" stroke="none" fill-rule="evenodd" points="7 10 12 15 17 10"></polygon>
	<polygon class="mdc-select__dropdown-icon-active" stroke="none" fill-rule="evenodd" points="7 15 12 10 17 15"></polygon>
				</svg>
				</span>
						</div>
		<div class="mdc-select__menu mdc-menu mdc-menu-surface mdc-menu-surface--fullwidth">
								<?php
							   // Assuming $component['ui_options'] is a string of options separated by commas
								$options = explode(',','ui_dropdown');
								$index = 0; // Initialize a counter variable
								 $selcted_index=0;
								?>
								 
							<ul class="mdc-list" role="listbox">
    <?php $index = 0; ?>
    <?php foreach ($dropdown_map as $option): ?>
        <?php   $isSelected = ($option === $value); ?>
        <li  class="mdc-list-item <?= $isSelected ? 'mdc-list-item--selected' : ''; ?>"   role="option"   aria-selected="<?= $isSelected ? 'true' : 'false'; ?>"  data-value="<?= esc($option); ?>"  >
            <span class="mdc-list-item__ripple"></span>
    <span  class="mdc-list-item__text"><?= esc($option); ?></span>
        </li>
        <?php $index++; ?>
    <?php endforeach; ?>
</ul>
								 
								</div>
							 </div>
						 
						 <!----------------------------------------------------------------------------------------------------------------------->
				    <?php elseif ($ui_type === 'Hue Slider Custom' ||$ui_type === 'Hue Slider') : ?>
				   <?php 
$ui_step_value = explode(',', $component['slider_step_value']);
$ui_range_min_value = explode(',', $component['display_value']['min']);
$ui_range_max_value = explode(',', $component['display_value']['max']);

$ui_step = isset($position) && $position !== false ? $ui_step_value[$position] : '';
$ui_range_min = isset($position) && $position !== false ? $ui_range_min_value[$position] : '';
$ui_range_max = isset($position) && $position !== false ? $ui_range_max_value[$position] : '';
$ui_cmd_value = $ui_range_min;

// Ensure $value is within the range
$value = isset($params[$component['default_name']]) ? $params[$component['default_name']] : $ui_range_min;
$value = max($ui_range_min, min($ui_range_max, $value));
?>
<div style="display: flex; align-items: center; justify-content: space-between;">
    <div class="label-container">
        <label class="mdc-typography--subtitle2" for="<?= esc($component['default_name']); ?>">
            <?= esc($component['default_name']); ?>
        </label>
    </div>
    <div class="colorPaletteBar" 
         data-min="<?= esc($ui_range_min); ?>" 
         data-max="<?= esc($ui_range_max); ?>" 
         data-value="<?= esc($value); ?>">
        <div class="selector"></div>
    </div>
    <span style="margin:15px"><?= esc($value); ?></span>
</div>
<!----------------------------------------------------------------------------------------------------------------------->
					<?php elseif ($ui_type === 'display'): ?>
		<div class="mdc-text-field mdc-text-field--filled <?= $ui_permission== 'Read' ? 'mdc-text-field--disabled' : ''; ?>">
							<span class="mdc-text-field__ripple"></span>
							<input class="mdc-text-field__input display-input" 
								   type="text" 
								   id="<?= esc($component['default_name']); ?>" 
								   aria-labelledby="<?= esc($component['default_name']); ?>-label" 
								   <?= $ui_permission != 'Write' && $ui_permission != 'Read/Write' ? 'disabled' : ''; ?> 
								   value="<?= esc($ui_cmd_value); ?>">
							<span class="mdc-floating-label" id="<?= esc($component['default_name']); ?>-label"><?= esc($component['default_name']); ?></span>
						</div>
						<!----------------------------------------------------------------------------------------------------------------------->
					<?php elseif ($ui_type === 'Text'): ?>
					 
<span style="z-index:5;margin:20px;margin-right:8px" class="mdc-floating-label" id="<?= esc($component['default_name']); ?>-label"><?= esc($component['default_name']); ?></span>
        <div style="background-color:#f0f1ff" class="mdc-text-field mdc-text-field--textarea mdc-text-field--filled<?= $ui_permission == 'Read' ? 'mdc-text-field--disabled' : ''; ?>"  >
							 <span class="mdc-text-field__ripple"></span>
			  <?php if(isset($params[$component['default_name']])): ?>
			 <?php if ($component['ui_description'] === 'Read/Write'): ?>
				<input type="text" style="background-color:lightgrey; width: 45%; height: 60px; box-sizing: border-box; border: none; padding: 10px; font-size: 16px;" name="hex_value[]" value="<?php echo $params[$component['default_name']]; ?>" />			
			 <?php else: ?>
		     <text style="z-index:1;margin-left:30%" class="mdc-text-field__input" 
				id="<?= esc($component['default_name']); ?>" 
			aria-labelledby="<?= esc($component['default_name']); ?>-label" 
			 <?= $ui_permission != 'write' && $ui_permission != 'Read/Write' ? 'disabled' : ''; ?>
					 rows="3"><?= esc($params[$component['default_name']]); ?></text>
					  <?php endif; ?>
					   <?php else: ?>
				  <?php if ($component['ui_description'] === 'Read/Write'): ?>
				<input type="text" style="background-color:lightgrey; width: 45%; height: 60px; box-sizing: border-box; border: none; padding: 10px; font-size: 16px;" name="hex_value[]" value="<?php echo $component['asperui_value']; ?>" />	
			 <?php else: ?>
		     <text style="z-index:1;margin-left:30%" class="mdc-text-field__input" 
				id="<?= esc($component['default_name']); ?>" 
			aria-labelledby="<?= esc($component['default_name']); ?>-label" 
			 <?= $ui_permission != 'write' && $ui_permission != 'Read/Write' ? 'disabled' : ''; ?>
					 rows="3"><?= esc($component['asperui_value']); ?></text>
					  <?php endif; ?>
					    <?php endif; ?>
						</div>
					  <!----------------------------------------------------------------------------------------------------------------------->
					 <?php elseif ($ui_type === 'Trigger'): ?>
						  <div style="display: flex; align-items: center; justify-content: space-between;">
						 <div class="label-container">
                      <label class="mdc-typography--subtitle2"  for="<?= esc($component['default_name']); ?>"><?= esc($component['default_name']); ?></label>
						</div>
							
							<div class="button-wrapper">
							<button class="round-button trigger-button" data-trigger-name="<?= esc($component['default_name']); ?>"></button>
						</div>
						</div>
<!----------------------------------------------------------------------------------------------------------------------->
					 <?php elseif ($ui_type === 'Button'): ?>
                         <div class="button-container" style="margin-top: 20px;">
                             <button class="mdc-button mdc-button--raised dynamic-action-button" data-action="<?= esc($component['asperui_value']); ?>">
                             <span class="mdc-button__label"><?= esc($component['default_name']); ?></span>
                             </button>
                         </div>	
          
          
   <!----------------------------------------------------------------------------------------------------------------------->
          
          
         
    								 
                    <?php endif; ?>	
                </div>
            </div>
           <?php elseif ($component['Field_description'] === "Trigger"): ?>
     
          <?php
$cmd_defaultvalue = explode(',', $component['default_name']);
$cmd_uitype = explode(',', $component['ui_type']);
      
 
foreach ($cmd_defaultvalue as $index => $default_value) {
    
    if (trim($default_value) === '') {
        continue;  

    }
    $default_value = isset($cmd_defaultvalue[$index]) ? $cmd_defaultvalue[$index] : '';
    $uitype = isset($cmd_uitype[$index]) ? $cmd_uitype[$index] : '';
                    
    switch ($uitype) {

        case 'Button':
         echo ' <div class="mdc-layout-grid__cell mdc-layout-grid__cell--span-10">';
   echo '  <div class="mdc-card" style="width:100%;margin-top:30px;margin-bottom:30px;background-color:#f1f0ff;padding:16px;">';
            echo '<button  type="button" class="mdc-button mdc-button--raised dynamic-action-button" style="width: 100px; height: 50px;font-size:15px;border:none">' . htmlspecialchars(trim($default_value)) . '</button>';
             echo '</div>';
              echo '</div>';
            break;

            case 'Auto Trigger with Timer':
           
            break;

        default:
            echo ' ';
            break;
    }
    
    
}
?>
        </text>
    </div>
    		 
                 
               <?php endif; ?>
            <?php endforeach; ?>
            <?php endforeach; ?>
             <?php endif; ?>	
                <?php endforeach; ?>
                <?php endif; ?>	
                <?php endforeach; ?>
            </div>
        </div>
      </div>
</div>
<div style="width:80%;height:40px;text-align:center;padding:15px;background-color:#f0f1ff;font-size:20px;margin-left:5px;border-bottom:0.5px solid grey;border-radius:10px">
 <?php echo "Device ID : ".$node2; ?>
</div>
<script>
    var userId = <?php echo json_encode($user_id); ?>;
    console.log(userId);
</script>







</script>

<script>
 function updateSliderValue(value) {
      const sliderElement = document.getElementById('slider-' + paramName);
    if (sliderElement) {
        const sliderInput = sliderElement.querySelector('.mdc-slider__input');
        const valueDisplay = sliderElement.querySelector('.current-value'); // Assuming you have a display element with this class
        if (sliderInput && valueDisplay) {
            sliderInput.value = value;
            valueDisplay.textContent = value; // Update the display element
            console.log(`Slider Value for ${paramName}: ${value}`); // Log the updated value with parameter name
        }
    }
}



 
</script>





	    <!-- Include Material Design switch JavaScript -->
<script src="https://unpkg.com/@material/switch@latest/dist/mdc.switch.js"></script>
<!-- Required Material Web JavaScript library -->
<script src="https://unpkg.com/material-components-web@latest/dist/material-components-web.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/material-components-web/11.0.0/material-components-web.min.js"></script>
 <script>
document.addEventListener('DOMContentLoaded', function () {
    initializeAllComponents();
});

function initializeAllComponents() {
    initializeTopAppBar();
    initializeSwitches();
    initializeSliders();
    initializeSelects();
    initializeTextFields();
	initializeTriggerButtons();
	initializeColorPaletteBar();
	initializeDynamicActionButtons();
	 

}

function initializeTopAppBar() {
    const topAppBarElement = document.querySelector('.mdc-top-app-bar');
    if (topAppBarElement) {
        mdc.topAppBar.MDCTopAppBar.attachTo(topAppBarElement);
    }
}


/*function initializeSliders() {
    document.querySelectorAll('.mdc-slider').forEach((sliderElement) => {
        const slider = new mdc.slider.MDCSlider(sliderElement);

        // Attach input event listeners
        slider.listen('MDCSlider:input', (event) => {
            let value = slider.getValue();
            const paramName = sliderElement.id.replace('slider-', ''); // Extract the unique parameter name
            const displayElement = document.getElementById(`sliderValueDisplay-${paramName}`);
            console.log(`${paramName}: ${value}`);

          
            if (displayElement) {
                displayElement.textContent = value; // Update the display with the slider's current value
            }

   
        });
    });
}
 */

function initializeSwitches() {
    document.querySelectorAll('.mdc-switch').forEach((sw) => {
        if (!sw.classList.contains('mdc-switch--checked')) { // Check if not already initialized
            const switchControl = new mdc.switchControl.MDCSwitch(sw);
        }
        // Event listener to update switch status text
        sw.querySelector('.mdc-switch__native-control').addEventListener('change', function() {
			  const switchId = sw.getAttribute('data-switch-id');
            console.log(`${switchId}  :${this.checked ? 'ON' : 'OFF'}`);
            const switchStatusDisplay = sw.nextElementSibling; // Assuming the status span immediately follows the switch
            switchStatusDisplay.textContent = this.checked ? 'ON' : 'OFF';


           // Construct the data to send
            const data = {
                value: this.checked,
                parameterName: switchId,
                user_id:userId
            };

            // Make the fetch request
            fetch("https://efactor.tech/v6/studio_mqtt.php", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data)
            })
            .then(response => {
                // Check if the response is ok
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                // Return the text of the response
                return response.text();
            })
            .then(responseText => {
                // Handle the response text
                console.log(responseText);
            })
            .catch(error => {
                // Handle errors
                console.error('There was a problem with the fetch operation:', error);
            });







        });
		
    });
}

function initializeTriggerButtons() {
    document.querySelectorAll('.trigger-button').forEach((button) => {
        button.addEventListener('mousedown', function() {
            // Example logic for a hold action
            let holdTimer = setTimeout(() => {
                console.log('Hold action triggered for', button.dataset.triggerName);
                // Perform the hold action here
            }, 1000); // Adjust time as needed

            // Clear the timer and recognize a tap if mouseup happens before the hold time
            button.addEventListener('mouseup', function() {
                clearTimeout(holdTimer);
				 console.log('Tap action triggered');
            });

            button.addEventListener('mouseleave', function() {
                clearTimeout(holdTimer);
            });
        });

            });
}



function initializeColorPaletteBar() {
    document.querySelectorAll('.colorPaletteBar').forEach(function(bar) {
        const selector = bar.querySelector('.selector');
        const min = parseFloat(bar.getAttribute('data-min'));
        const max = parseFloat(bar.getAttribute('data-max'));
        const value = parseFloat(bar.getAttribute('data-value'));
        let isDragging = false;

        function updateSelectorPosition(newLeft) {
            selector.style.left = `${newLeft}px`;
            // Change the selector's color based on its new position
            changeSelectorColor(selector, newLeft, bar.offsetWidth);
        }

        function getPositionFromValue(val) {
            const width = bar.offsetWidth;
            return ((val - min) / (max - min)) * width;
        }

        // Set the initial position of the selector
        const initialLeft = getPositionFromValue(value);
        updateSelectorPosition(initialLeft);

        bar.addEventListener('click', function(e) {
            if (!isDragging) {
                const rect = bar.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const newLeft = Math.max(0, Math.min(x, bar.offsetWidth - selector.offsetWidth));
                updateSelectorPosition(newLeft);
            }
        });

        bar.addEventListener('mousedown', function(e) {
            isDragging = true;
            const rect = bar.getBoundingClientRect();

            function onMouseMove(e) {
                const x = e.clientX - rect.left;
                const newLeft = Math.max(0, Math.min(x, bar.offsetWidth - selector.offsetWidth));
                updateSelectorPosition(newLeft);
            }

            function onMouseUp() {
                isDragging = false;
                document.removeEventListener('mousemove', onMouseMove);
                document.removeEventListener('mouseup', onMouseUp);
            }

            document.addEventListener('mousemove', onMouseMove);
            document.addEventListener('mouseup', onMouseUp);
        });
    });
}

function changeSelectorColor(selector, x, width) {
    const colorTransitionEnd = width * 0.895;
    let color;
    if (x > colorTransitionEnd) {
        color = '#FFFFFF';
    } else {
        const hue = (x / colorTransitionEnd) * 360;
        color = `hsl(${hue}, 100%, 50%)`;
    }
    selector.style.backgroundColor = color;
    console.log('Color set to:', color); // Debugging
}
function getColorAtPosition(x, width) {
    const colorTransitionEnd = width * 0.895;
    if (x > colorTransitionEnd) {
        return '#FFFFFF';
    } else {
        const hue = (x / colorTransitionEnd) * 360;
        return `hsl(${hue}, 100%, 50%)`;
    }
}
initializeColorPaletteBar();
/*function initializeSliders() {
    document.querySelectorAll('.mdc-slider').forEach((sliderElement) => {
        const slider = new mdc.slider.MDCSlider(sliderElement);
        // Attach input event listeners or other event listeners here
		   // Listen for input events on the slider
        slider.listen('MDCSlider:input', (event) => {
            // Use the value from the event detail if direct access isn't working
			console.log(`Slider Value: ${slider.getValue()}`);
            const value = event.detail.value;
            sliderValueDisplay.textContent = value; // Update the display with the slider's current value
        });
		
    });
}

*/

/* function initializeSliders() {
    document.querySelectorAll('.mdc-slider').forEach((sliderElement) => {
        const slider = new mdc.slider.MDCSlider(sliderElement);

        // Attach input event listeners
        slider.listen('MDCSlider:input', (event) => {
            let value = slider.getValue();
            const paramName = sliderElement.id.replace('slider-', ''); // Extract the unique parameter name
            const displayElement = document.getElementById(`sliderValueDisplay-${paramName}`);
            console.log(`${paramName}: ${value}`);

          
            if (displayElement) {
                displayElement.textContent = value; // Update the display with the slider's current value
                 fetch(https://efactor.tech/mqtt.php);  
            }

   
        });
    });
}*/

/*----------------------------------------------------------------------*/
 
function initializeSliders() {
    document.querySelectorAll('.mdc-slider').forEach((sliderElement) => {
        const slider = new mdc.slider.MDCSlider(sliderElement);

        // Extract parameter name from the slider's id
        const paramName = sliderElement.id.replace('slider-', '');
        
        // Get the initial value for this parameter from the associated span
        const initialValue = parseFloat(document.getElementById(`sliderValueDisplay-${paramName}`).textContent.trim());

        // Set the slider's initial value
        slider.setValue(initialValue);

        // Attach input event listeners
        slider.listen('MDCSlider:input', (event) => {
            let value = slider.getValue();
            const displayElement = document.getElementById(`sliderValueDisplay-${paramName}`);
            console.log(`${paramName}: ${value}`);
            if (displayElement) {
                displayElement.textContent = value;
            }

            // Construct the data to send
            const data = {
                value: value,
                parameterName: paramName,
                user_id: userId // Assuming userId is defined elsewhere in your script
            };

            // Make the fetch request
            fetch("https://efactor.tech/v6/studio_mqtt.php", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data)
            })
            .then(response => {
                // Check if the response is ok
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                // Return the text of the response
                return response.text();
            })
            .then(responseText => {
                // Handle the response text
                console.log(responseText);
            })
            .catch(error => {
                // Handle errors
                console.error('There was a problem with the fetch operation:', error);
            });
        });
    });
}


/*---------------------------------------------------------------------*/

 function initializeSelects() {
    document.querySelectorAll('.mdc-select').forEach((selectElement) => {
        const select = mdc.select.MDCSelect.attachTo(selectElement);
        
         // Listen for change events on the select
        select.listen('MDCSelect:change', () => {
            const paramName = selectElement.id.replace('select-', ''); // Extract the unique parameter name
            const displayElement = document.getElementById(`selectValueDisplay-${paramName}`);
            console.log(`${paramName} : ${select.value}`);   
            console.log(`${paramName} Index: ${select.selectedIndex}`);
             if (displayElement) {
                displayElement.textContent = select.value;
            }
        });         
    });
}




/*

function initializeSelects() {
    document.querySelectorAll('.mdc-select').forEach((selectElement) => {
        const select = mdc.select.MDCSelect.attachTo(selectElement);
        
        // Listen for change events on the select
        select.listen('MDCSelect:change', () => {
            const paramName = selectElement.id.replace('select-', ''); // Extract the unique parameter name
            const displayElement = document.getElementById(`selectValueDisplay-${paramName}`);
            console.log(`${paramName}: ${select.value}`);   
            console.log(`${paramName} Index: ${select.selectedIndex}`);
            
            if (displayElement) {
                displayElement.textContent = select.value;
            }

            // Construct the data to send
            const data = {
                value: select.value,
                parameterName: paramName,
                user_id: userId // Include the user_id
            };

            // Make the fetch request
            fetch("https://efactor.tech/v6/studio_mqtt.php", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data)
            })
            .then(response => {
                // Check if the response is ok
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                // Return the text of the response
                return response.text();
            })
            .then(responseText => {
                // Handle the response text
                console.log(responseText);
            })
            .catch(error => {
                // Handle errors
                console.error('There was a problem with the fetch operation:', error);
            });
        });
    });
}

*/
function initializeTextFields() {
    document.querySelectorAll('.mdc-text-field').forEach((textField) => {
        const mdcField = mdc.textField.MDCTextField.attachTo(textField);
        // Check if this is necessary for your use case; it forces a layout update
        // which might only be necessary under certain conditions.
        if (textField.querySelector('.mdc-text-field__input').value) {
            mdcField.layout();
        }
        
    });
}



function initializeDynamicActionButtons() {
    const dynamicActionButtons = document.querySelectorAll('.dynamic-action-button');

    dynamicActionButtons.forEach((button) => {
        button.addEventListener('click', function() {
            const action = this.dataset.action; // Using 'this' to ensure we're getting the dataset of the clicked button
            
            // Handling URL redirections
            if (action && action.startsWith('http')) {
                window.location.href = action;
            } 
            // Handling function calls
            else if (action) {
                if (typeof window[action] === 'function') {
                    window[action]();
                } else {
                    console.error('Function not found:', action);
                }
            } else {
                console.error('Action is undefined or not set.');
            }
        });
    });
}


function exampleFunction() {
    console.log('Example function called by dynamic button');
	 
    // Select all input elements marked as display inputs
   const displayInputs = document.querySelectorAll('.display-input');
    
    displayInputs.forEach((input, index) => {
        console.log(`Value from ${input.id} (${index + 1}):`, input.value);
        // Additional processing can be done here, such as sending these values to a server
    });
}

	


/*----------------------------------------------------------------*/
mdc.autoInit();

    document.addEventListener('DOMContentLoaded', function () {
        // Event listeners for toggles
        document.querySelectorAll('.mdc-switch').forEach(function (element) {
            element.addEventListener('change', function (event) {
                const switchId = event.target.getAttribute('data-switch-id');
                const isChecked = event.target.checked;
                const statusText = isChecked ? 'ON' : 'OFF';
                event.target.closest('.toggle-wrapper').querySelector('.switch-status').innerText = statusText;

                // Save the toggle state to the database
             //   saveState(switchId, isChecked);
            });
        });

        // Event listeners for sliders
        document.querySelectorAll('.mdc-slider__input').forEach(function (element) {
            element.addEventListener('input', function (event) {
                const sliderId = event.target.closest('.mdc-slider').id.replace('slider-', '');
                const value = event.target.value;
                document.getElementById(`sliderValueDisplay-${sliderId}`).innerText = value;

                // Save the slider value to the database
                saveState(sliderId, value);
            });
        });

        // Event listeners for dropdowns
        document.querySelectorAll('.mdc-select').forEach(function (element) {
            element.addEventListener('change', function (event) {
                const selectId = event.target.getAttribute('data-select-id');
                const selectedValue = event.detail.value;

                // Save the selected value to the database
                saveState(selectId, selectedValue);
            });
        });

        // Function to save state to the database
       /* function saveState(id, value) {
            fetch('items/savepage', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ id: id, value: value })
            }).then(response => response.json())
              .then(data => console.log('Success:', data))
              .catch(error => console.error('Error:', error));
        }*/
    });




/*----------------------------------------------------------------*/
</script>
</body>
</html>
